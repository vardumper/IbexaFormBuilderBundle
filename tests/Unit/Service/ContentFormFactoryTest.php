<?php

declare(strict_types=1);

use Ibexa\Contracts\Core\FieldType\Value;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\LocationList;
use Ibexa\Contracts\Core\Repository\Values\Content\Thumbnail;
use Ibexa\Contracts\Core\Repository\Values\Content\VersionInfo;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinitionCollection;
use Ibexa\Core\FieldType\Checkbox\Value as CheckboxValue;
use Ibexa\Core\FieldType\Selection\Value as SelectionValue;
use Ibexa\Core\FieldType\TextLine\Value as TextLineValue;
use Ibexa\Core\Repository\ContentService;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use vardumper\IbexaFormBuilderBundle\Service\ConstraintResolver;
use vardumper\IbexaFormBuilderBundle\Service\ContentFormFactory;

function makeContentFormFactory(
    ?FormFactoryInterface $formFactory = null,
    ?TagAwareCacheInterface $cache = null,
): ContentFormFactory {
    $formFactory ??= testMock(FormFactoryInterface::class);
    $cache ??= testMock(TagAwareCacheInterface::class);

    return new ContentFormFactory(
        testMock(ContentService::class),
        testMock(LocationService::class),
        testMock(ContentTypeService::class),
        $formFactory,
        $cache,
        new ConstraintResolver(),
    );
}

function makeFormBuilderMock(): FormBuilderInterface
{
    $form = testMock(FormInterface::class);
    $builder = testMock(FormBuilderInterface::class);
    $builder->method('add')->willReturnSelf();
    $builder->method('create')->willReturnSelf();
    $builder->method('getForm')->willReturn($form);

    return $builder;
}

it('createForm returns a FormInterface for an empty structure', function (): void {
    $builder = makeFormBuilderMock();

    $formFactory = testMock(FormFactoryInterface::class);
    $formFactory->method('createBuilder')->willReturn($builder);

    $factory = makeContentFormFactory(formFactory: $formFactory);

    $result = $factory->createForm([
        'formName' => 'my-form',
        'method' => 'POST',
        'fields' => [],
    ], '/action');

    expect($result)->toBeInstanceOf(FormInterface::class);
});

it('createForm passes form name, method and action to the builder', function (): void {
    $builder = makeFormBuilderMock();
    $capturedOptions = [];

    $formFactory = testMock(FormFactoryInterface::class);
    $formFactory->method('createBuilder')->willReturnCallback(
        static function (mixed $type, mixed $data, array $options) use ($builder, &$capturedOptions): FormBuilderInterface {
            $capturedOptions = $options;

            return $builder;
        },
    );

    $factory = makeContentFormFactory(formFactory: $formFactory);
    $factory->createForm([
        'formName' => 'contact',
        'method' => 'GET',
        'fields' => [],
    ], '/submit');

    expect($capturedOptions['method'])->toBe('GET')
        ->and($capturedOptions['attr']['name'])->toBe('contact')
        ->and($capturedOptions['action'])->toBe('/submit');
});

it('createForm adds fields to the builder', function (): void {
    $addedFields = [];
    $builder = makeFormBuilderMock();
    $builder->method('add')->willReturnCallback(
        static function (mixed $name) use ($builder, &$addedFields): FormBuilderInterface {
            $addedFields[] = $name;

            return $builder;
        },
    );

    $formFactory = testMock(FormFactoryInterface::class);
    $formFactory->method('createBuilder')->willReturn($builder);

    $factory = makeContentFormFactory(formFactory: $formFactory);
    $factory->createForm([
        'formName' => 'test',
        'method' => 'POST',
        'fields' => [
            [
                'identifier' => 'email_field',
                'typeClass' => \Symfony\Component\Form\Extension\Core\Type\TextType::class,
                'options' => ['label' => 'Email', 'attr' => [], 'row_attr' => []],
            ],
            [
                'identifier' => 'message_field',
                'typeClass' => \Symfony\Component\Form\Extension\Core\Type\TextareaType::class,
                'options' => ['label' => 'Message', 'attr' => [], 'row_attr' => []],
            ],
        ],
    ], '/action');

    expect($addedFields)->toContain('email_field')
        ->and($addedFields)->toContain('message_field');
});

it('createForm instantiates constraint defs into live objects', function (): void {
    $addedOptions = [];
    $builder = makeFormBuilderMock();
    $builder->method('add')->willReturnCallback(
        static function (mixed $name, mixed $type, array $options) use ($builder, &$addedOptions): FormBuilderInterface {
            $addedOptions = $options;

            return $builder;
        },
    );

    $formFactory = testMock(FormFactoryInterface::class);
    $formFactory->method('createBuilder')->willReturn($builder);

    $factory = makeContentFormFactory(formFactory: $formFactory);
    $factory->createForm([
        'formName' => 'test',
        'method' => 'POST',
        'fields' => [
            [
                'identifier' => 'name',
                'typeClass' => \Symfony\Component\Form\Extension\Core\Type\TextType::class,
                'options' => [
                    'attr' => [],
                    'row_attr' => [],
                    '_constraint_defs' => [
                        ['class' => \Symfony\Component\Validator\Constraints\NotBlank::class, 'options' => []],
                    ],
                ],
            ],
        ],
    ], '/action');

    expect($addedOptions)->toHaveKey('constraints')
        ->and($addedOptions['constraints'][0])->toBeInstanceOf(\Symfony\Component\Validator\Constraints\NotBlank::class);
});

it('createForm builds nested fieldset with children', function (): void {
    $fieldsetBuilder = makeFormBuilderMock();
    $rootBuilder = makeFormBuilderMock();
    $rootBuilder->method('create')->willReturn($fieldsetBuilder);

    $addedToRoot = [];
    $rootBuilder->method('add')->willReturnCallback(
        static function (mixed $arg) use ($rootBuilder, &$addedToRoot): FormBuilderInterface {
            $addedToRoot[] = is_string($arg) ? $arg : 'builder';

            return $rootBuilder;
        },
    );

    $formFactory = testMock(FormFactoryInterface::class);
    $formFactory->method('createBuilder')->willReturn($rootBuilder);

    $factory = makeContentFormFactory(formFactory: $formFactory);
    $factory->createForm([
        'formName' => 'test',
        'method' => 'POST',
        'fields' => [
            [
                'identifier' => 'group',
                'typeClass' => \Symfony\Component\Form\Extension\Core\Type\FormType::class,
                'options' => ['attr' => [], 'row_attr' => []],
                'children' => [
                    [
                        'identifier' => 'inner_field',
                        'typeClass' => \Symfony\Component\Form\Extension\Core\Type\TextType::class,
                        'options' => ['attr' => [], 'row_attr' => []],
                    ],
                ],
            ],
        ],
    ], '/action');

    expect($addedToRoot)->toContain('builder');
});

// getFormStructure — field value resolution

/**
 * Real (non-mock) ContentType value object. PHPUnit 12 __get stubbing is
 * unreliable for protected value-object properties, so test doubles are
 * anonymous subclasses with real properties and the inherited __get.
 */
function makeTestContentType(string $identifier, array $fieldDefinitions): ContentType
{
    return new class($identifier, $fieldDefinitions) extends ContentType {
        public function __construct(
            private string $testIdentifier,
            private array $testFieldDefinitions,
        ) {
            parent::__construct(['identifier' => $this->testIdentifier]);
        }

        public function getFieldDefinition(string $fieldDefinitionIdentifier): ?FieldDefinition
        {
            return $this->testFieldDefinitions[$fieldDefinitionIdentifier] ?? null;
        }

        public function getContentTypeGroups(): array
        {
            return [];
        }

        public function getFieldDefinitions(): FieldDefinitionCollection
        {
            throw new \LogicException('Not implemented in test double.');
        }

        public function getNames(): array
        {
            return [];
        }

        public function getName(?string $languageCode = null): ?string
        {
            return null;
        }

        public function getDescriptions(): array
        {
            return [];
        }

        public function getDescription($languageCode = null): ?string
        {
            return null;
        }
    };
}

function makeTestFieldDefinition(string $fieldTypeIdentifier, array $settings): FieldDefinition
{
    return new class($fieldTypeIdentifier, $settings) extends FieldDefinition {
        public function __construct(
            private string $testFieldTypeIdentifier,
            private array $testFieldSettings,
        ) {
            parent::__construct(['fieldTypeIdentifier' => $this->testFieldTypeIdentifier]);
        }

        public function getFieldSettings(): array
        {
            return $this->testFieldSettings;
        }

        public function getValidatorConfiguration(): array
        {
            return [];
        }

        public function getNames(): array
        {
            return [];
        }

        public function getName(?string $languageCode = null): ?string
        {
            return null;
        }

        public function getDescriptions(): array
        {
            return [];
        }

        public function getDescription($languageCode = null): ?string
        {
            return null;
        }
    };
}

function makeTestContent(
    ContentType $contentType,
    ContentInfo $contentInfo,
    array $fields,
    array $fieldValues,
): Content {
    return new class($contentType, $contentInfo, $fields, $fieldValues) extends Content {
        public function __construct(
            private ContentType $testContentType,
            private ContentInfo $testContentInfo,
            private array $testFields,
            private array $testFieldValues,
        ) {
            parent::__construct([]);
        }

        public function __get($property): mixed
        {
            return match ($property) {
                'id' => $this->testContentInfo->id,
                'contentType' => $this->testContentType,
                'contentInfo' => $this->testContentInfo,
                default => parent::__get($property),
            };
        }

        /** The contract declares no contentType/contentInfo properties, so the inherited
         * __isset (property_exists) would make "… ?? null" short-circuit before __get. */
        public function __isset($property): bool
        {
            return \in_array($property, ['id', 'contentType', 'contentInfo'], true) || parent::__isset($property);
        }

        public function getContentType(): ContentType
        {
            return $this->testContentType;
        }

        public function getFieldValue(string $fieldDefIdentifier, ?string $languageCode = null): ?Value
        {
            return $this->testFieldValues[$fieldDefIdentifier] ?? null;
        }

        public function getFields(): iterable
        {
            return $this->testFields;
        }

        public function getFieldsByLanguage(?string $languageCode = null): iterable
        {
            return [];
        }

        public function getField(string $fieldDefIdentifier, ?string $languageCode = null): ?Field
        {
            return null;
        }

        public function getVersionInfo(): VersionInfo
        {
            throw new \LogicException('Not implemented in test double.');
        }

        public function getThumbnail(): ?Thumbnail
        {
            return null;
        }

        public function getDefaultLanguageCode(): string
        {
            return 'eng-GB';
        }
    };
}

function makeTestLocation(Content $content): Location
{
    return new class($content) extends Location {
        public function __construct(Content $content)
        {
            parent::__construct(['content' => $content]);
        }

        public function getContentInfo(): ContentInfo
        {
            throw new \LogicException('Not implemented in test double.');
        }

        public function getParentLocation(): ?Location
        {
            return null;
        }
    };
}

function makeTestField(string $identifier, mixed $value, string $fieldTypeIdentifier): Field
{
    return new Field([
        'fieldDefIdentifier' => $identifier,
        'value' => $value,
        'fieldTypeIdentifier' => $fieldTypeIdentifier,
    ]);
}

it('getFormStructure resolves selection option keys to values and booleans to real bools', function (): void {
    /** Regression: on Ibexa 5+/6 the field type identifiers are ibexa_selection / ibexa_boolean;
     * before the fix the raw option key (e.g. 18) leaked into the HTML type attribute. */
    $selectionSettings = ['options' => [18 => 'text', 5 => 'email', 16 => 'submit'], 'isMultiple' => false];

    /** Child 1 — modern (Ibexa 5+/6) identifiers. */
    $contentType1 = makeTestContentType('form_builder_input', [
        'form_builder_type' => makeTestFieldDefinition('ibexa_selection', $selectionSettings),
        'form_builder_required' => makeTestFieldDefinition('ibexa_boolean', []),
    ]);
    $child1 = makeTestContent($contentType1, new ContentInfo(['id' => 101, 'contentTypeId' => 201]), [
        makeTestField('form_builder_type', new SelectionValue([18]), 'ibexa_selection'),
        makeTestField('form_builder_required', new CheckboxValue(false), 'ibexa_boolean'),
    ], [
        'name' => new TextLineValue('Full Name'),
    ]);

    /** Child 2 — legacy (Ibexa 4.x) identifiers. */
    $contentType2 = makeTestContentType('form_builder_input', [
        'form_builder_type' => makeTestFieldDefinition('ezselection', $selectionSettings),
        'form_builder_required' => makeTestFieldDefinition('ezboolean', []),
    ]);
    $child2 = makeTestContent($contentType2, new ContentInfo(['id' => 102, 'contentTypeId' => 202]), [
        makeTestField('form_builder_type', new SelectionValue([5]), 'ezselection'),
        makeTestField('form_builder_required', new CheckboxValue(true), 'ezboolean'),
    ], [
        'name' => new TextLineValue('Email'),
    ]);

    /** Child 3 — submit button with an empty label: default_value becomes the button's label
     * (buttons render their value attribute from the label, not from data). */
    $contentType3 = makeTestContentType('form_builder_button', [
        'form_builder_default_value' => makeTestFieldDefinition('ibexa_textline', []),
    ]);
    $child3 = makeTestContent($contentType3, new ContentInfo(['id' => 103, 'contentTypeId' => 203]), [
        makeTestField('form_builder_default_value', new TextLineValue('Send'), 'ibexa_textline'),
    ], [
        'name' => new TextLineValue('Submit'),
    ]);

    $formContent = makeTestContent(
        makeTestContentType('form_builder_form', []),
        new ContentInfo(['id' => 77, 'mainLocationId' => 1, 'modificationDate' => null]),
        [],
        [
            'name' => new TextLineValue('Search Form'),
            'method' => new TextLineValue('post'),
        ],
    );

    $contentService = testMock(ContentService::class);
    $contentService->method('loadContent')->with(77)->willReturn($formContent);

    $locationService = testMock(LocationService::class);
    $locationService->method('loadLocation')->with(1)->willReturn(makeTestLocation($formContent));
    $locationService->method('loadLocationChildren')
        ->willReturn(new LocationList(['locations' => [makeTestLocation($child1), makeTestLocation($child2), makeTestLocation($child3)]]));

    $contentTypeService = testMock(ContentTypeService::class);
    $contentTypeService->method('loadContentType')->willReturnCallback(
        static fn (int $contentTypeId): ContentType => match ($contentTypeId) {
            201 => $contentType1,
            202 => $contentType2,
            203 => $contentType3,
            default => throw new \RuntimeException(\sprintf('Unexpected content type id "%d".', $contentTypeId)),
        },
    );

    $cache = testMock(TagAwareCacheInterface::class);
    $cache->method('get')->willReturnCallback(
        static function (string $key, callable $callback, ?float $beta = null, ?array $tags = null) {
            return $callback(testMock(ItemInterface::class));
        },
    );

    $factory = new ContentFormFactory(
        $contentService,
        $locationService,
        $contentTypeService,
        testMock(FormFactoryInterface::class),
        $cache,
        new ConstraintResolver(),
    );

    $structure = $factory->getFormStructure(77);

    expect($structure['formName'])->toBe('Search Form')
        ->and($structure['method'])->toBe('post')
        ->and($structure['fields'][0]['identifier'])->toBe('Full_Name')
        ->and($structure['fields'][0]['options']['attr']['type'])->toBe('text')
        ->and($structure['fields'][0]['options']['required'])->toBeFalse()
        ->and($structure['fields'][1]['options']['attr']['type'])->toBe('email')
        ->and($structure['fields'][1]['options']['required'])->toBeTrue()
        ->and($structure['fields'][2]['typeClass'])->toBe(\Symfony\Component\Form\Extension\Core\Type\SubmitType::class)
        ->and($structure['fields'][2]['options']['label'])->toBe('Send');
});

it('getFormStructure keeps an explicit label over default_value on submit buttons', function (): void {
    $contentType = makeTestContentType('form_builder_button', [
        'form_builder_label' => makeTestFieldDefinition('ibexa_textline', []),
        'form_builder_default_value' => makeTestFieldDefinition('ibexa_textline', []),
    ]);
    $child = makeTestContent($contentType, new ContentInfo(['id' => 104, 'contentTypeId' => 204]), [
        makeTestField('form_builder_label', new TextLineValue('Go'), 'ibexa_textline'),
        makeTestField('form_builder_default_value', new TextLineValue('Send'), 'ibexa_textline'),
    ], [
        'name' => new TextLineValue('Submit'),
    ]);

    $formContent = makeTestContent(
        makeTestContentType('form_builder_form', []),
        new ContentInfo(['id' => 78, 'mainLocationId' => 1, 'modificationDate' => null]),
        [],
        ['name' => new TextLineValue('Form')],
    );

    $contentService = testMock(ContentService::class);
    $contentService->method('loadContent')->with(78)->willReturn($formContent);

    $locationService = testMock(LocationService::class);
    $locationService->method('loadLocation')->with(1)->willReturn(makeTestLocation($formContent));
    $locationService->method('loadLocationChildren')
        ->willReturn(new LocationList(['locations' => [makeTestLocation($child)]]));

    $contentTypeService = testMock(ContentTypeService::class);
    $contentTypeService->method('loadContentType')->willReturnCallback(
        static fn (int $contentTypeId): ContentType => match ($contentTypeId) {
            204 => $contentType,
            default => throw new \RuntimeException(\sprintf('Unexpected content type id "%d".', $contentTypeId)),
        },
    );

    $cache = testMock(TagAwareCacheInterface::class);
    $cache->method('get')->willReturnCallback(
        static function (string $key, callable $callback, ?float $beta = null, ?array $tags = null) {
            return $callback(testMock(ItemInterface::class));
        },
    );

    $factory = new ContentFormFactory(
        $contentService,
        $locationService,
        $contentTypeService,
        testMock(FormFactoryInterface::class),
        $cache,
        new ConstraintResolver(),
    );

    $structure = $factory->getFormStructure(78);

    expect($structure['fields'][0]['options']['label'])->toBe('Go');
});
