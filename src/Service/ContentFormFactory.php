<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Service;

use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\FieldType\Selection\Value as SelectionValue;
use Ibexa\Core\Repository\ContentService;
use InvalidArgumentException;
use Symfony\Component\Form\Extension\Core\Type as FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use vardumper\IbexaFormBuilderBundle\Form\Type\DatalistType;
use vardumper\IbexaFormBuilderBundle\Form\Type\MeterType;
use vardumper\IbexaFormBuilderBundle\Form\Type\OutputType;
use vardumper\IbexaFormBuilderBundle\Form\Type\ProgressType;

class ContentFormFactory
{
    /** @var array<int, ContentType> */
    private array $contentTypeCache = [];

    public function __construct(
        private readonly ContentService $contentService,
        private readonly LocationService $locationService,
        private readonly ContentTypeService $contentTypeService,
        private readonly FormFactoryInterface $formFactory,
        private readonly TagAwareCacheInterface $cache,
        private readonly ConstraintResolver $constraintResolver,
    ) {
    }

    /** @return array<string, mixed> */
    public function getFormStructure(int $contentId): array
    {
        return $this->cache->get(
            "form_structure_{$contentId}",
            function (ItemInterface $item) use ($contentId) {
                $item->expiresAfter(3600);
                $item->tag(["form_{$contentId}", 'forms']);

                $content = $this->contentService->loadContent($contentId);
                $mainLocation = $this->locationService->loadLocation($content->contentInfo->mainLocationId);

                return [
                    'formName' => $content->getFieldValue('name') ? $content->getFieldValue('name')->__toString() ?: 'form' : 'form',
                    'method' => $content->getFieldValue('method') ? $content->getFieldValue('method')->__toString() : 'POST',
                    'attr' => $this->extractFormAttributes($content),
                    'enctype' => $this->extractFormValue($content, 'enctype'),
                    'novalidate' => (bool) $this->extractFormValue($content, 'novalidate'),
                    'modificationDate' => $content->contentInfo->modificationDate,
                    'fields' => $this->extractFieldsStructure($mainLocation),
                ];
            },
        );
    }

    /**
     * @param array<string, mixed> $structure
     * @return FormInterface<mixed>
     */
    public function createForm(array $structure, string $action): FormInterface
    {
        $options = [
            'attr' => \array_merge($structure['attr'] ?? [], ['name' => $structure['formName']]),
            'action' => $action,
            'method' => $structure['method'],
        ];

        if (!empty($structure['enctype'])) {
            $options['enctype'] = $structure['enctype'];
        }

        if (!empty($structure['novalidate'])) {
            $options['novalidate'] = true;
        }

        /** @var FormBuilderInterface<mixed> $builder */
        $builder = $this->formFactory->createBuilder(FormType\FormType::class, null, $options);

        $this->buildFormFromStructure($builder, $structure['fields']);

        return $builder->getForm();
    }

    /**
     * Form-level HTML/ARIA attributes from the form content item, as Symfony
     * `attr` options. `enctype`/`novalidate` are FormType options, not attrs,
     * and are handled separately by createForm().
     *
     * @return array<string, mixed>
     */
    private function extractFormAttributes(Content $content): array
    {
        $attr = [];

        foreach (['accept_charset', 'autocomplete', 'autocorrect', 'target', 'id', 'class', 'style', 'title', 'lang', 'dir', 'tabindex', 'accesskey', 'slot'] as $key) {
            $value = $this->extractFormValue($content, $key);
            if ($value !== null && $value !== '') {
                $attr[\str_replace('_', '-', $key)] = $value;
            }
        }

        foreach (['hidden', 'draggable'] as $key) {
            if ($this->extractFormValue($content, $key)) {
                $attr[$key] = $key;
            }
        }

        $translate = $this->extractFormValue($content, 'translate');
        if ($translate !== null && $translate !== '') {
            $attr['translate'] = $translate;
        }

        foreach ($this->extractFormValue($content, 'data_attributes') ?? [] as $row) {
            $name = \trim((string) ($row['name'] ?? ''));
            if ($name !== '') {
                $attr['data-' . $name] = $row['value'] ?? '';
            }
        }

        foreach ($this->extractFormValue($content, 'alpine_attributes') ?? [] as $row) {
            $directive = \trim((string) ($row['directive'] ?? ''));
            if ($directive !== '') {
                $attr[$directive] = $row['value'] ?? '';
            }
        }

        /** Generic aria_* → aria-* (same rule as buildFieldOptions). */
        foreach (['aria_label', 'aria_invalid', 'aria_live', 'aria_atomic', 'aria_relevant', 'aria_details', 'aria_keyshortcuts', 'aria_roledescription'] as $key) {
            $value = $this->extractFormValue($content, $key);
            if ($value !== null && $value !== '') {
                $attr['aria-' . \str_replace('_', '-', \substr($key, 5))] = $value;
            }
        }

        return $attr;
    }

    /** Read one form-level field value as a scalar, bool, or matrix rows. */
    private function extractFormValue(Content $content, string $key): mixed
    {
        $value = $content->getFieldValue($key);
        if ($value === null) {
            return null;
        }

        if (isset($value->bool)) {
            return (bool) $value->bool;
        }

        if (isset($value->selection) && \is_array($value->selection) && isset($value->selection[0])) {
            $contentType = $this->loadContentType((int) $content->contentInfo->contentTypeId);
            $definition = $contentType->getFieldDefinition($key) ?? $contentType->getFieldDefinition('form_builder_' . $key);
            $settings = $definition?->getFieldSettings() ?? [];

            return $settings['options'][$value->selection[0]] ?? null;
        }

        if (isset($value->rows) && \is_array($value->rows)) {
            $rows = [];
            foreach ($value->rows as $row) {
                $cells = $row->cells ?? [];
                if (!empty(\array_filter(\array_map('strval', $cells)))) {
                    $rows[] = $cells;
                }
            }

            return $rows;
        }

        return \trim((string) $value);
    }

    /** @return list<array<string, mixed>> */
    private function extractFieldsStructure(Location $location): array
    {
        $fields = [];

        foreach ($this->getSortedChildLocations($location) as $childLocation) {
            $childContent = $childLocation->getContent();
            if ($this->isOptionContent($childContent)) {
                continue;
            }

            $typeClass = $this->determineTypeClass($childContent);
            $fieldData = [
                'identifier' => $this->getFieldIdentifier($childContent),
                'typeClass' => $typeClass,
                'options' => $this->buildFieldOptions($childContent, $typeClass),
            ];

            if ($typeClass === FormType\ChoiceType::class) {
                [$fieldData['choices'], $fieldData['choice_attr'], $fieldData['choice_data']] = $this->buildChoicesFromChildren($childLocation);
            }

            if ($typeClass === DatalistType::class) {
                $fieldData['native_options'] = $this->buildDatalistOptions($childLocation);
            }

            if ($typeClass === FormType\FormType::class) {
                $fieldData['children'] = $this->extractFieldsStructure($childLocation);
            }

            $fields[] = $fieldData;
        }

        return $fields;
    }

    /**
     * @param FormBuilderInterface<mixed> $builder
     * @param list<array<string, mixed>> $fields
     */
    private function buildFormFromStructure(FormBuilderInterface $builder, array $fields): void
    {
        foreach ($fields as $fieldData) {
            $options = $fieldData['options'];

            /** Instantiate serialisable constraint definitions into live objects. */
            $constraintDefs = $options['_constraint_defs'] ?? [];
            unset($options['_constraint_defs']);
            if (!empty($constraintDefs)) {
                $options['constraints'] = \array_map(ConstraintResolver::instantiate(...), $constraintDefs);
            }

            if (isset($fieldData['choices'])) {
                $options['choices'] = $fieldData['choices'];
            }

            if (!empty($fieldData['choice_attr'])) {
                $choiceAttr = $fieldData['choice_attr'];
                $options['choice_attr'] = static fn (mixed $label, mixed $value): array => $choiceAttr[(string) $value] ?? [];
            }

            if (!empty($fieldData['choice_data'])) {
                $options['data'] = \count($fieldData['choice_data']) === 1 ? $fieldData['choice_data'][0] : $fieldData['choice_data'];
            }

            if (!empty($fieldData['native_options'])) {
                $options['native_options'] = $fieldData['native_options'];
            }

            if ($fieldData['typeClass'] === FormType\FormType::class && isset($fieldData['children'])) {
                /** @var FormBuilderInterface<mixed> $fieldsetBuilder */
                $fieldsetBuilder = $builder->create($fieldData['identifier'], $fieldData['typeClass'], $options);
                $this->buildFormFromStructure($fieldsetBuilder, $fieldData['children']);
                $builder->add($fieldsetBuilder);

                continue;
            }

            $builder->add($fieldData['identifier'], $fieldData['typeClass'], $options);
        }
    }

    private function determineTypeClass(Content $content): string
    {
        $typeFieldValue = $content->getFieldValue('form_builder_type') ?? $content->getFieldValue('type');
        $selection = $typeFieldValue instanceof SelectionValue ? $typeFieldValue->selection : null;

        // An empty selection (e.g. a Button with no type picked) falls back
        // to the content-type default, like a missing field.
        if ($selection === null || $selection === []) {
            $identifier = $content->contentType->identifier ?? null;

            return match ($identifier) {
                'form_builder_textarea' => FormType\TextareaType::class,
                'form_builder_fieldset',
                'form_builder_horizontal_group' => FormType\FormType::class,
                'form_builder_select' => FormType\ChoiceType::class,
                'form_builder_input' => FormType\TextType::class,
                'form_builder_button' => FormType\SubmitType::class,
                'form_builder_datalist' => DatalistType::class,
                'form_builder_output' => OutputType::class,
                'form_builder_progress' => ProgressType::class,
                'form_builder_meter' => MeterType::class,
                default => throw new InvalidArgumentException(\sprintf('Form field type is not specified for content type "%s".', $identifier)),
            };
        }

        if (!isset($selection[0])) {
            throw new InvalidArgumentException('Form field type is not specified.');
        }

        $fieldDefinition = $this->loadContentType((int) $content->contentInfo->contentTypeId)
            ->getFieldDefinition('form_builder_type')
            ?? $this->loadContentType((int) $content->contentInfo->contentTypeId)->getFieldDefinition('type');
        if ($fieldDefinition === null) {
            throw new InvalidArgumentException('Form field type settings are not properly configured.');
        }
        $fieldSettings = $fieldDefinition->getFieldSettings();
        $field = $selection[0];

        if (!isset($fieldSettings['options'][$field])) {
            throw new InvalidArgumentException('Form field type settings are not properly configured.');
        }

        $type = $fieldSettings['options'][$field];
        /** Symfony has no ImageType/MonthType/WeekType and no datetime-local type; render as text and keep the HTML type via attr. */
        if (\in_array($type, ['image', 'month', 'week', 'datetime-local'], true)) {
            return FormType\TextType::class;
        }

        $typeClass = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\' . \ucfirst($type) . 'Type';

        if (!\class_exists($typeClass)) {
            throw new InvalidArgumentException(\sprintf('Unsupported form field type "%s".', $type));
        }

        return $typeClass;
    }

    private function isTruthyFieldValue(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on';
    }

    /** @return list<array{value: string, label: string, disabled: bool}> */
    private function buildDatalistOptions(Location $datalistLocation): array
    {
        $options = [];
        foreach ($this->getSortedChildLocations($datalistLocation) as $childLocation) {
            $childContent = $childLocation->getContent();
            if (!$this->isOptionContent($childContent)) {
                continue;
            }
            $label = \trim((string) ($childContent->getFieldValue('label')?->__toString()
                ?? $childContent->getFieldValue('name')?->__toString()
                ?? $childContent->contentInfo->name));
            $value = \trim((string) ($childContent->getFieldValue('value')?->__toString() ?? $label));
            $options[] = [
                'value' => $value !== '' ? $value : (string) $childContent->id,
                'label' => $label !== '' ? $label : $value,
                'disabled' => $this->getOptionBool($childContent, 'disabled'),
            ];
        }

        return $options;
    }

    /**
     * Per-type role allowlist (plan §5.1). Native elements already carry
     * implicit roles; an explicit role is only emitted when it changes
     * semantics or serves a custom rendering.
     *
     * @var array<string, list<string>>
     */
    private const ROLE_ALLOWLIST = [
        'form_builder_form' => ['form', 'search'],
        'form_builder_input' => ['combobox', 'switch', 'textbox', 'slider', 'spinbutton'],
        'form_builder_textarea' => ['textbox'],
        'form_builder_select' => ['combobox', 'listbox'],
        'form_builder_option' => ['option'],
        'form_builder_optgroup' => ['group'],
        'form_builder_fieldset' => ['group'],
        'form_builder_horizontal_group' => ['group'],
        'form_builder_button' => ['button', 'link'],
        'form_builder_datalist' => [],
        'form_builder_output' => ['status', 'alert'],
        'form_builder_progress' => ['progressbar'],
        'form_builder_meter' => ['meter'],
    ];

    private function isAllowedRole(string $contentTypeIdentifier, string $role): bool
    {
        return \in_array($role, self::ROLE_ALLOWLIST[$contentTypeIdentifier] ?? [], true);
    }

    /** @return array<string, mixed> */
    private function buildFieldOptions(Content $content, string $typeClass): array
    {
        $options = ['attr' => [], 'row_attr' => []];
        $contentType = $this->loadContentType((int) $content->contentInfo->contentTypeId);

        $fieldValues = [];
        foreach ($content->getFields() as $field) {
            $fieldDefinition = $contentType->getFieldDefinition($field->fieldDefIdentifier);
            if ($fieldDefinition !== null) {
                $fieldValues[$field->fieldDefIdentifier] = $this->getFieldValue($field, $fieldDefinition);
            }
        }

        $hideLabel = $fieldValues['hide_label'] ?? $fieldValues['form_builder_hide_label'] ?? false;

        /** Buttons render their value attribute from the label, not from data. */
        $isButtonType = \in_array($typeClass, [FormType\SubmitType::class, FormType\ButtonType::class], true);

        /** Cross-field consistency (issue #18): contradictory attributes are
         *  dropped at render, even from stale stored values. */
        $inputType = (string) ($fieldValues['type'] ?? $fieldValues['form_builder_type'] ?? '');
        $isTextLike = $typeClass === FormType\TextareaType::class
            || \in_array($inputType, ['text', 'email', 'url', 'tel', 'search', 'password'], true)
            || ($inputType === '' && $typeClass === FormType\TextType::class);
        $isNumericOrDate = \in_array($inputType, ['number', 'range', 'date', 'time', 'datetime-local', 'month', 'week'], true)
            || $typeClass === ProgressType::class || $typeClass === MeterType::class;

        /** Native HTML attributes whose aria_* twins are suppressed (plan §5): native wins, never auto-sync. */
        $suppressedAria = [];
        foreach (['hidden' => 'aria_hidden', 'disabled' => 'aria_disabled', 'readonly' => 'aria_readonly', 'required' => 'aria_required', 'checked' => 'aria_checked', 'selected' => 'aria_selected'] as $native => $aria) {
            if ($this->isTruthyFieldValue($fieldValues[$native] ?? $fieldValues['form_builder_' . $native] ?? null)) {
                $suppressedAria[] = $aria;
            }
        }
        /** A rendered <label> makes aria-labelledby/aria-label redundant (plan §5). */
        $hasVisibleLabel = !empty($fieldValues['label'] ?? $fieldValues['form_builder_label'] ?? null) && !$hideLabel;
        if ($hasVisibleLabel) {
            $suppressedAria[] = 'aria_labelledby';
            $suppressedAria[] = 'aria_label';
        }

        if (($content->contentType->identifier ?? null) === 'form_builder_horizontal_group') {
            $options['attr']['data-type'] = 'horizontal_group';
        }

        foreach ($fieldValues as $fieldIdentifier => $fieldValue) {
            /** Strip form_builder_ prefix for matching */
            $key = \str_starts_with($fieldIdentifier, 'form_builder_') ? \substr($fieldIdentifier, 13) : $fieldIdentifier;

            /** Skip matrix fields – handled after the loop */
            if (\is_array($fieldValue)) {
                continue;
            }

            match ($key) {
                'label' => $options['label'] = (!empty($fieldValue) && !$hideLabel) ? $fieldValue : false,
                'helper_text' => !empty($fieldValue) && ($options['row_attr']['data-helper-text'] = $fieldValue),
                'label_wrap' => $fieldValue && ($options['row_attr']['data-label-wrap'] = true),
                'label_after' => $fieldValue && ($options['row_attr']['data-label-after'] = true),
                'placeholder' => !empty($fieldValue) && ($options['attr']['placeholder'] = $fieldValue),
                /** CheckboxType renders its own type="checkbox"; setting attr.type duplicates it. */
                'type' => $typeClass !== FormType\CheckboxType::class && !empty($fieldValue) && ($options['attr']['type'] = $fieldValue),
                /** Submit/Button types accept no `data` option; their value
                 *  becomes the label via the fallback below instead.
                 *  CheckboxType expects boolean data, so its value becomes
                 *  the input's value attribute instead. */
                'value' => $typeClass === FormType\CheckboxType::class
                    ? (!empty($fieldValue) && ($options['value'] = $fieldValue))
                    : (!$isButtonType && !empty($fieldValue) && ($options['data'] = $fieldValue)),
                'default_value' => $typeClass === FormType\CheckboxType::class
                    ? (!empty($fieldValue) && ($options['value'] = $fieldValue))
                    : (!$isButtonType && !empty($fieldValue) && ($options['data'] = $fieldValue)),
                'required' => ($typeClass !== FormType\SubmitType::class && $typeClass !== FormType\ButtonType::class) && ($options['required'] = (bool) $fieldValue),
                'disabled' => $options['disabled'] = (bool) $fieldValue,
                'readonly' => $fieldValue && ($options['attr']['readonly'] = 'readonly'),
                'checked' => $fieldValue && ($options['attr']['checked'] = 'checked'),
                'expanded' => $typeClass === FormType\ChoiceType::class && ($options['expanded'] = (bool) $fieldValue),
                'multiple' => $typeClass === FormType\ChoiceType::class && ($options['multiple'] = (bool) $fieldValue),
                'role' => !empty($fieldValue) && $this->isAllowedRole($content->getContentType()->getIdentifier(), (string) $fieldValue)
                    && ($options['attr']['role'] = $fieldValue),
                'autocomplete' => !empty($fieldValue) && ($options['attr']['autocomplete'] = $fieldValue),
                'autocorrect' => !empty($fieldValue) && ($options['attr']['autocorrect'] = $fieldValue),
                'autofocus' => $fieldValue && ($options['attr']['autofocus'] = 'autofocus'),
                'maxlength' => $isTextLike && !empty($fieldValue) && ($options['attr']['maxlength'] = $fieldValue),
                'minlength' => $isTextLike && !empty($fieldValue) && ($options['attr']['minlength'] = $fieldValue),
                'size' => !empty($fieldValue) && ($options['attr']['size'] = $fieldValue),
                'min' => !empty($fieldValue) && ($options['attr']['min'] = $fieldValue),
                'max' => !empty($fieldValue) && ($options['attr']['max'] = $fieldValue),
                'low' => !empty($fieldValue) && ($options['attr']['low'] = $fieldValue),
                'high' => !empty($fieldValue) && ($options['attr']['high'] = $fieldValue),
                'optimum' => !empty($fieldValue) && ($options['attr']['optimum'] = $fieldValue),
                'step' => !empty($fieldValue) && ($options['attr']['step'] = $fieldValue),
                'pattern' => $isTextLike && !empty($fieldValue) && ($options['attr']['pattern'] = $fieldValue),
                'accept' => !empty($fieldValue) && ($options['attr']['accept'] = $fieldValue),
                'wrap' => !empty($fieldValue) && ($options['attr']['wrap'] = $fieldValue),
                'rows' => !empty($fieldValue) && ($options['attr']['rows'] = $fieldValue),
                'cols' => !empty($fieldValue) && ($options['attr']['cols'] = $fieldValue),
                'inputmode' => $isTextLike && !empty($fieldValue) && ($options['attr']['inputmode'] = $fieldValue),
                'dirname' => !empty($fieldValue) && ($options['attr']['dirname'] = $fieldValue),
                'list' => !empty($fieldValue) && ($options['attr']['list'] = $fieldValue),
                'for' => !empty($fieldValue) && ($options['attr']['for'] = $fieldValue),
                'id' => !empty($fieldValue) && ($options['attr']['id'] = $fieldValue),
                'class' => !empty($fieldValue) && ($options['attr']['class'] = $fieldValue),
                'style' => !empty($fieldValue) && ($options['attr']['style'] = $fieldValue),
                'title' => !empty($fieldValue) && ($options['attr']['title'] = $fieldValue),
                'lang' => !empty($fieldValue) && ($options['attr']['lang'] = $fieldValue),
                'dir' => !empty($fieldValue) && ($options['attr']['dir'] = $fieldValue),
                'tabindex' => !empty($fieldValue) && ($options['attr']['tabindex'] = $fieldValue),
                'hidden' => $fieldValue && ($options['attr']['hidden'] = 'hidden'),
                'draggable' => $fieldValue && ($options['attr']['draggable'] = 'true'),
                'translate' => !empty($fieldValue) && ($options['attr']['translate'] = $fieldValue),
                'slot' => !empty($fieldValue) && ($options['attr']['slot'] = $fieldValue),
                'popover' => !empty($fieldValue) && ($options['attr']['popover'] = $fieldValue),
                'form_owner' => !empty($fieldValue) && ($options['attr']['form'] = $fieldValue),
                'popovertarget' => !empty($fieldValue) && ($options['attr']['popovertarget'] = $fieldValue),
                'popovertargetaction' => !empty($fieldValue) && ($options['attr']['popovertargetaction'] = $fieldValue),
                'command' => !empty($fieldValue) && ($options['attr']['command'] = $fieldValue),
                'commandfor' => !empty($fieldValue) && ($options['attr']['commandfor'] = $fieldValue),
                'formaction' => !empty($fieldValue) && ($options['attr']['formaction'] = $fieldValue),
                'formenctype' => !empty($fieldValue) && ($options['attr']['formenctype'] = $fieldValue),
                'formmethod' => !empty($fieldValue) && ($options['attr']['formmethod'] = $fieldValue),
                'formnovalidate' => $fieldValue && ($options['attr']['formnovalidate'] = 'formnovalidate'),
                'formtarget' => !empty($fieldValue) && ($options['attr']['formtarget'] = $fieldValue),
                'accesskey' => !empty($fieldValue) && ($options['attr']['accesskey'] = $fieldValue),
                'autocapitalize' => !empty($fieldValue) && ($options['attr']['autocapitalize'] = $fieldValue),
                'contenteditable' => !empty($fieldValue) && ($options['attr']['contenteditable'] = $fieldValue),
                'spellcheck' => !empty($fieldValue) && ($options['attr']['spellcheck'] = $fieldValue),
                'alt' => !empty($fieldValue) && ($options['attr']['alt'] = $fieldValue),
                'src' => !empty($fieldValue) && ($options['attr']['src'] = $fieldValue),
                'height' => !empty($fieldValue) && ($options['attr']['height'] = $fieldValue),
                'width' => !empty($fieldValue) && ($options['attr']['width'] = $fieldValue),
                /** Generic aria_* → aria-* (strip aria_ prefix, replace _ with -), unless suppressed by a native attribute */
                default => $fieldValue !== null && $fieldValue !== '' && \str_starts_with($key, 'aria_') && !\in_array($key, $suppressedAria, true)
                    && !(\in_array($key, ['aria_valuemin', 'aria_valuemax', 'aria_valuenow'], true) && !$isNumericOrDate)
                    ? ($options['attr']['aria-' . \str_replace('_', '-', \substr($key, 5))] = $fieldValue)
                    : null,
            };
        }

        /**
         * Buttons render their value attribute from the label, not from data — so an empty
         * label leaves an invisible button. Fall back to value / default value; an explicit
         * non-empty label always wins.
         */
        if ($isButtonType && empty($options['label'] ?? null)) {
            foreach (['value', 'form_builder_value', 'default_value', 'form_builder_default_value'] as $key) {
                if (!empty($fieldValues[$key] ?? null)) {
                    $options['label'] = $fieldValues[$key];
                    break;
                }
            }
        }

        /** Native progress/meter derive aria-valuemin/max/now from value/min/max (issue #20). */
        if ($typeClass === ProgressType::class || $typeClass === MeterType::class) {
            $defaultMax = $typeClass === ProgressType::class ? '100' : '100';
            $options['attr']['aria-valuemin'] ??= $options['attr']['min'] ?? '0';
            $options['attr']['aria-valuemax'] ??= $options['attr']['max'] ?? $defaultMax;
            if (isset($options['data'])) {
                $options['attr']['aria-valuenow'] ??= (string) $options['data'];
            }
        }

        /** Matrix: data_attributes → data-* HTML attributes */
        $dataAttrs = $fieldValues['data_attributes'] ?? $fieldValues['form_builder_data_attributes'] ?? [];
        if (\is_array($dataAttrs)) {
            foreach ($dataAttrs as $row) {
                $name = \trim((string) ($row['name'] ?? ''));
                if ($name !== '') {
                    $options['attr']['data-' . $name] = $row['value'] ?? '';
                }
            }
        }

        /** Matrix: alpine_attributes → raw directive attributes */
        $alpineAttrs = $fieldValues['alpine_attributes'] ?? $fieldValues['form_builder_alpine_attributes'] ?? [];
        if (\is_array($alpineAttrs)) {
            foreach ($alpineAttrs as $row) {
                $directive = \trim((string) ($row['directive'] ?? ''));
                if ($directive !== '') {
                    $options['attr'][$directive] = $row['value'] ?? '';
                }
            }
        }

        /** Resolve constraints from HTML attrs + manual JSON config, stored as definitions for cache serialisability. */
        $constraintDefs = $this->constraintResolver->resolve($fieldValues);
        if (!empty($constraintDefs)) {
            $options['_constraint_defs'] = $constraintDefs;
        }

        return $options;
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, array<string, mixed>>, 2: list<string>}
     *         [choices, choice_attr keyed by value, selected values]
     */
    private function buildChoicesFromChildren(Location $selectLocation): array
    {
        $choices = [];
        $choiceAttr = [];
        $selected = [];

        foreach ($this->getSortedChildLocations($selectLocation) as $childLocation) {
            $childContent = $childLocation->getContent();
            if ($this->isOptgroupContent($childContent)) {
                [$groupChoices, $groupAttr, $groupSelected] = $this->buildChoicesFromChildren($childLocation);
                if ($groupChoices !== []) {
                    $groupLabel = \trim((string) ($childContent->getFieldValue('label')?->__toString()
                        ?? $childContent->getFieldValue('name')?->__toString()
                        ?? $childContent->contentInfo->name));
                    $choices[$groupLabel !== '' ? $groupLabel : 'group_' . $childContent->id] = $groupChoices;
                    $choiceAttr = \array_merge($choiceAttr, $groupAttr);
                    if ($this->getOptionBool($childContent, 'disabled')) {
                        // ChoiceGroupView has no attr channel, so a disabled
                        // optgroup is rendered by disabling all its options.
                        foreach ($this->flattenChoiceValues($groupChoices) as $groupValue) {
                            $choiceAttr[$groupValue]['disabled'] = true;
                        }
                    }
                    $selected = [...$selected, ...$groupSelected];
                }

                continue;
            }

            if (!$this->isOptionContent($childContent)) {
                continue;
            }

            $label = \trim((string) ($childContent->getFieldValue('label')?->__toString()
                ?? $childContent->getFieldValue('name')?->__toString()
                ?? $childContent->contentInfo->name));
            $label = $label !== '' ? $label : 'option_' . $childContent->id;

            $value = \trim((string) ($childContent->getFieldValue('value')?->__toString() ?? $label));
            $value = $value !== '' ? $value : (string) $childContent->id;

            $choices[$label] = $value;

            $attrs = [];
            if ($this->getOptionBool($childContent, 'disabled')) {
                $attrs['disabled'] = true;
            }
            // Option ARIA attributes via choice_attr (plan §5 suppression:
            // aria-selected/aria-hidden are dropped when the native
            // selected/hidden state is set).
            foreach (['aria_controls', 'aria_describedby', 'aria_labelledby', 'aria_busy', 'aria_hidden', 'aria_selected', 'aria_posinset', 'aria_setsize', 'aria_level', 'aria_details', 'aria_keyshortcuts', 'aria_roledescription', 'aria_live', 'aria_relevant', 'aria_atomic'] as $ariaKey) {
                if (($ariaKey === 'aria_selected' && $this->getOptionBool($childContent, 'selected'))
                    || ($ariaKey === 'aria_hidden' && $this->getOptionBool($childContent, 'hidden'))) {
                    continue;
                }
                $ariaValue = $childContent->getFieldValue($ariaKey);
                if ($ariaValue !== null && \trim((string) $ariaValue) !== '') {
                    $attrs['aria-' . \str_replace('_', '-', \substr($ariaKey, 5))] = (string) $ariaValue;
                }
            }
            if ($attrs !== []) {
                $choiceAttr[$value] = $attrs;
            }

            if ($this->getOptionBool($childContent, 'selected')) {
                $selected[] = $value;
            }
        }

        return [$choices, $choiceAttr, $selected];
    }

    /** @return list<string> Leaf values of a (possibly nested) choices array. */
    private function flattenChoiceValues(array $choices): array
    {
        $values = [];
        foreach ($choices as $choice) {
            if (\is_array($choice)) {
                $values = [...$values, ...$this->flattenChoiceValues($choice)];
            } else {
                $values[] = (string) $choice;
            }
        }

        return $values;
    }

    /** Read a boolean field value from an option/optgroup content item. */
    private function getOptionBool(Content $content, string $key): bool
    {
        $value = $content->getFieldValue($key);
        if ($value === null) {
            return false;
        }

        if (isset($value->bool)) {
            return (bool) $value->bool;
        }

        return \filter_var((string) $value, \FILTER_VALIDATE_BOOLEAN);
    }

    /** @return list<Location> */
    private function getSortedChildLocations(Location $parentLocation): array
    {
        $locations = $this->locationService->loadLocationChildren($parentLocation)->locations;

        \usort($locations, static function (Location $left, Location $right): int {
            $leftContent = $left->getContent();
            $rightContent = $right->getContent();
            $leftOrder = (int) ($leftContent->getFieldValue('form_builder_order')?->__toString()
                ?? $leftContent->getFieldValue('order')?->__toString()
                ?? 0);
            $rightOrder = (int) ($rightContent->getFieldValue('form_builder_order')?->__toString()
                ?? $rightContent->getFieldValue('order')?->__toString()
                ?? 0);

            return $leftOrder <=> $rightOrder;
        });

        return $locations;
    }

    private function getFieldIdentifier(Content $content): string
    {
        $identifier = \trim((string) ($content->getFieldValue('name')?->__toString() ?? $content->contentInfo->name));

        if ($identifier === '') {
            return 'field_' . $content->id;
        }

        /** Symfony form names: start with letter/digit/underscore, contain only letters, digits, underscores, hyphens, colons. */
        $slug = \preg_replace('/[^a-zA-Z0-9_\-:]/', '_', $identifier) ?? '';
        $slug = \preg_replace('/^[^a-zA-Z0-9_]+/', '', $slug) ?? '';
        $slug = \preg_replace('/_+/', '_', $slug) ?? '';
        $slug = \trim($slug, '_');

        return $slug !== '' ? $slug : 'field_' . $content->id;
    }

    private function isOptionContent(Content $content): bool
    {
        return \in_array($content->contentType->identifier ?? null, ['form_builder_option', 'option'], true);
    }

    private function isOptgroupContent(Content $content): bool
    {
        return \in_array($content->contentType->identifier ?? null, ['form_builder_optgroup', 'optgroup'], true);
    }

    private function loadContentType(int $contentTypeId): ContentType
    {
        if (!isset($this->contentTypeCache[$contentTypeId])) {
            $this->contentTypeCache[$contentTypeId] = $this->contentTypeService->loadContentType($contentTypeId);
        }

        return $this->contentTypeCache[$contentTypeId];
    }

    private function getFieldValue(Field $field, FieldDefinition $fieldDefinition): mixed
    {
        $fieldType = $fieldDefinition->fieldTypeIdentifier;

        /** Accept both legacy (Ibexa 4.x) and modern (Ibexa 5+/6) field type identifiers. */
        if (\in_array($fieldType, ['ezselection', 'ibexa_selection'], true)) {
            $selection = $field->value->selection;
            if ($selection === null || !isset($selection[0])) {
                return null;
            }

            $fieldSettings = $fieldDefinition->getFieldSettings();

            return $fieldSettings['options'][$selection[0]] ?? null;
        }

        if (\in_array($fieldType, ['ezboolean', 'ibexa_boolean'], true)) {
            return $field->value->bool ?? false;
        }

        if ($fieldType === 'ibexa_matrix') {
            $rows = [];
            foreach ($field->value->rows ?? [] as $row) {
                $cells = $row->cells ?? [];
                if (!empty(\array_filter(\array_map('strval', $cells)))) {
                    $rows[] = $cells;
                }
            }

            return $rows;
        }

        return \trim($field->value->__toString());
    }
}
