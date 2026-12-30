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
use Ibexa\Core\Repository\Values\Content\Content as RealContent;
use Ibexa\Core\Repository\Values\Content\VersionInfo as RealVersionInfo;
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

/** @param Field[] $fields */
function makeRealContent(array $fields, string $contentTypeIdentifier): RealContent
{
    $contentType = testMock(ContentType::class);
    $contentType->method('getIdentifier')->willReturn($contentTypeIdentifier);
    (new ReflectionProperty(ContentType::class, 'identifier'))->setValue($contentType, $contentTypeIdentifier);

    $contentInfo = new ContentInfo([
        'id' => 1,
        'contentTypeId' => 1,
        'name' => 'Test',
        'sectionId' => 1,
        'currentVersionNo' => 1,
        'published' => true,
        'ownerId' => 1,
        'modificationDate' => new DateTimeImmutable(),
        'publishedDate' => new DateTimeImmutable(),
        'remoteId' => 'test',
        'mainLanguageCode' => 'eng-GB',
        'status' => ContentInfo::STATUS_PUBLISHED,
        'isHidden' => false,
    ]);

    return new RealContent([
        'versionInfo' => new RealVersionInfo(['contentInfo' => $contentInfo]),
        'contentType' => $contentType,
        'internalFields' => $fields,
    ]);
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

it('createForm passes form-level attr, enctype and novalidate to the builder', function (): void {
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
        'method' => 'POST',
        'attr' => ['class' => 'form--contact', 'aria-label' => 'Contact form', 'accept-charset' => 'utf-8'],
        'enctype' => 'multipart/form-data',
        'novalidate' => true,
        'fields' => [],
    ], '/submit');

    expect($capturedOptions['attr']['class'])->toBe('form--contact')
        ->and($capturedOptions['attr']['aria-label'])->toBe('Contact form')
        ->and($capturedOptions['attr']['accept-charset'])->toBe('utf-8')
        ->and($capturedOptions['attr']['name'])->toBe('contact')
        ->and($capturedOptions['enctype'])->toBe('multipart/form-data')
        ->and($capturedOptions['novalidate'])->toBeTrue();
});

it('createForm propagates choice_attr and selected choice data', function (): void {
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
                'identifier' => 'colour',
                'typeClass' => \Symfony\Component\Form\Extension\Core\Type\ChoiceType::class,
                'options' => ['label' => 'Colour', 'attr' => [], 'row_attr' => []],
                'choices' => ['Red' => 'red', 'Blue' => 'blue'],
                'choice_attr' => ['blue' => ['disabled' => true]],
                'choice_data' => ['red'],
            ],
        ],
    ], '/action');

    expect($addedOptions['choices'])->toBe(['Red' => 'red', 'Blue' => 'blue'])
        ->and($addedOptions['data'])->toBe('red')
        ->and($addedOptions['choice_attr']('Blue', 'blue'))->toBe(['disabled' => true])
        ->and($addedOptions['choice_attr']('Red', 'red'))->toBe([]);
});

it('determineTypeClass resolves form_builder_type selection to CheckboxType', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $definition = testMock(FieldDefinition::class);
    $definition->method('getFieldSettings')->willReturn(['options' => ['button', 'checkbox', 'color']]);
    $contentType = testMock(ContentType::class);
    $contentType->method('getFieldDefinition')->willReturn($definition);
    $contentTypeService->method('loadContentType')->willReturn($contentType);

    $content = makeRealContent([
        new Field(['fieldDefIdentifier' => 'form_builder_type', 'languageCode' => 'eng-GB', 'value' => new SelectionValue([1])]),
    ], 'form_builder_input');

    $factory = new ContentFormFactory(
        testMock(ContentService::class),
        testMock(LocationService::class),
        $contentTypeService,
        testMock(FormFactoryInterface::class),
        testMock(TagAwareCacheInterface::class),
        new ConstraintResolver(),
    );

    $method = new ReflectionMethod($factory, 'determineTypeClass');

    expect($method->invoke($factory, $content))->toBe(\Symfony\Component\Form\Extension\Core\Type\CheckboxType::class);
});

it('determineTypeClass falls back to the content type when the type selection is empty', function (): void {
    $contentInfo = new ContentInfo(['id' => 1, 'contentTypeId' => 1, 'name' => 'Test', 'sectionId' => 1, 'currentVersionNo' => 1, 'published' => true, 'ownerId' => 1, 'modificationDate' => new DateTimeImmutable(), 'publishedDate' => new DateTimeImmutable(), 'remoteId' => 'test', 'mainLanguageCode' => 'eng-GB', 'status' => ContentInfo::STATUS_PUBLISHED, 'isHidden' => false]);
    $content = makeTestContent(makeTestContentType('form_builder_button', []), $contentInfo, [
        makeTestField('form_builder_type', new SelectionValue([]), 'ezselection'),
    ], []);

    $method = new ReflectionMethod(makeContentFormFactory(), 'determineTypeClass');

    expect($method->invoke(makeContentFormFactory(), $content))->toBe(\Symfony\Component\Form\Extension\Core\Type\SubmitType::class);
});

it('determineTypeClass maps image, month, week and datetime-local to TextType', function (string $type, int $index): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $definition = testMock(FieldDefinition::class);
    $definition->method('getFieldSettings')->willReturn(['options' => ['image', 'month', 'week', 'datetime-local']]);
    $contentType = testMock(ContentType::class);
    $contentType->method('getFieldDefinition')->willReturn($definition);
    $contentTypeService->method('loadContentType')->willReturn($contentType);

    $content = makeRealContent([
        new Field(['fieldDefIdentifier' => 'type', 'languageCode' => 'eng-GB', 'value' => new SelectionValue([$index])]),
    ], 'form_builder_input');

    $factory = new ContentFormFactory(
        testMock(ContentService::class),
        testMock(LocationService::class),
        $contentTypeService,
        testMock(FormFactoryInterface::class),
        testMock(TagAwareCacheInterface::class),
        new ConstraintResolver(),
    );

    $method = new ReflectionMethod($factory, 'determineTypeClass');

    expect($method->invoke($factory, $content))->toBe(\Symfony\Component\Form\Extension\Core\Type\TextType::class);
})->with([['image', 0], ['month', 1], ['week', 2], ['datetime-local', 3]]);

it('buildFieldOptions passes through previously dropped attributes', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $definition = testMock(FieldDefinition::class);
    $definition->method('getFieldSettings')->willReturn([]);
    $contentType = testMock(ContentType::class);
    $contentType->method('getFieldDefinition')->willReturnCallback(
        static function (string $identifier) use ($definition): FieldDefinition {
            (new ReflectionProperty(FieldDefinition::class, 'fieldTypeIdentifier'))->setValue($definition, 'ibexa_string');

            return $definition;
        },
    );
    $contentTypeService->method('loadContentType')->willReturn($contentType);

    $fields = [
        new Field(['fieldDefIdentifier' => 'form_builder_accesskey', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('k')]),
        new Field(['fieldDefIdentifier' => 'form_builder_autocapitalize', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('words')]),
        new Field(['fieldDefIdentifier' => 'form_builder_contenteditable', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('plaintext-only')]),
        new Field(['fieldDefIdentifier' => 'form_builder_spellcheck', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('false')]),
        new Field(['fieldDefIdentifier' => 'form_builder_alt', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('A picture')]),
        new Field(['fieldDefIdentifier' => 'form_builder_src', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('https://example.test/p.png')]),
        new Field(['fieldDefIdentifier' => 'form_builder_height', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('40')]),
        new Field(['fieldDefIdentifier' => 'form_builder_width', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('60')]),
    ];

    $content = makeRealContent($fields, 'form_builder_input');

    $factory = new ContentFormFactory(
        testMock(ContentService::class),
        testMock(LocationService::class),
        $contentTypeService,
        testMock(FormFactoryInterface::class),
        testMock(TagAwareCacheInterface::class),
        new ConstraintResolver(),
    );

    $method = new ReflectionMethod($factory, 'buildFieldOptions');
    $options = $method->invoke($factory, $content, \Symfony\Component\Form\Extension\Core\Type\TextType::class);

    expect($options['attr']['accesskey'])->toBe('k')
        ->and($options['attr']['autocapitalize'])->toBe('words')
        ->and($options['attr']['contenteditable'])->toBe('plaintext-only')
        ->and($options['attr']['spellcheck'])->toBe('false')
        ->and($options['attr']['alt'])->toBe('A picture')
        ->and($options['attr']['src'])->toBe('https://example.test/p.png')
        ->and($options['attr']['height'])->toBe('40')
        ->and($options['attr']['width'])->toBe('60');
});

function makeBuildFieldOptionsFactory(ContentTypeService $contentTypeService): ContentFormFactory
{
    return new ContentFormFactory(
        testMock(ContentService::class),
        testMock(LocationService::class),
        $contentTypeService,
        testMock(FormFactoryInterface::class),
        testMock(TagAwareCacheInterface::class),
        new ConstraintResolver(),
    );
}

function makeStringFieldDefinition(): FieldDefinition
{
    $definition = testMock(FieldDefinition::class);
    $definition->method('getFieldSettings')->willReturn([]);
    (new ReflectionProperty(FieldDefinition::class, 'fieldTypeIdentifier'))->setValue($definition, 'ibexa_string');

    return $definition;
}

it('suppresses aria_* values duplicated by native attributes and visible labels', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $contentType = testMock(ContentType::class);
    $contentType->method('getFieldDefinition')->willReturn(makeStringFieldDefinition());
    $contentTypeService->method('loadContentType')->willReturn($contentType);

    $content = makeRealContent([
        new Field(['fieldDefIdentifier' => 'form_builder_label', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('Name')]),
        new Field(['fieldDefIdentifier' => 'form_builder_hidden', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('1')]),
        new Field(['fieldDefIdentifier' => 'form_builder_aria_hidden', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('true')]),
        new Field(['fieldDefIdentifier' => 'form_builder_aria_label', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('Name')]),
        new Field(['fieldDefIdentifier' => 'form_builder_aria_labelledby', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('other-id')]),
        new Field(['fieldDefIdentifier' => 'form_builder_disabled', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('1')]),
        new Field(['fieldDefIdentifier' => 'form_builder_aria_disabled', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('true')]),
        new Field(['fieldDefIdentifier' => 'form_builder_aria_live', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('polite')]),
    ], 'form_builder_input');

    $method = new ReflectionMethod(makeBuildFieldOptionsFactory($contentTypeService), 'buildFieldOptions');
    $options = $method->invoke(makeBuildFieldOptionsFactory($contentTypeService), $content, \Symfony\Component\Form\Extension\Core\Type\TextType::class);

    expect($options['attr'])->not->toHaveKeys(['aria-hidden', 'aria-label', 'aria-labelledby', 'aria-disabled'])
        ->and($options['attr']['aria-live'])->toBe('polite')
        ->and($options['attr']['hidden'])->toBe('hidden');
});

it('does not set data on submit buttons, using value as label instead', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $contentType = testMock(ContentType::class);
    $contentType->method('getFieldDefinition')->willReturn(makeStringFieldDefinition());
    $contentTypeService->method('loadContentType')->willReturn($contentType);

    $content = makeRealContent([
        new Field(['fieldDefIdentifier' => 'form_builder_value', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('Send')]),
    ], 'form_builder_button');

    $method = new ReflectionMethod(makeBuildFieldOptionsFactory($contentTypeService), 'buildFieldOptions');
    $options = $method->invoke(makeBuildFieldOptionsFactory($contentTypeService), $content, \Symfony\Component\Form\Extension\Core\Type\SubmitType::class);

    expect($options)->not->toHaveKey('data')
        ->and($options['label'])->toBe('Send');
});

it('only emits roles from the per-type allowlist', function (): void {
    $method = new ReflectionMethod(makeContentFormFactory(), 'isAllowedRole');

    expect($method->invoke(makeContentFormFactory(), 'form_builder_fieldset', 'group'))->toBeTrue()
        ->and($method->invoke(makeContentFormFactory(), 'form_builder_fieldset', 'banner'))->toBeFalse()
        ->and($method->invoke(makeContentFormFactory(), 'form_builder_input', 'combobox'))->toBeTrue()
        ->and($method->invoke(makeContentFormFactory(), 'form_builder_input', 'main'))->toBeFalse()
        ->and($method->invoke(makeContentFormFactory(), 'form_builder_datalist', 'group'))->toBeFalse()
        ->and($method->invoke(makeContentFormFactory(), 'form_builder_form', 'search'))->toBeTrue();
});

it('buildChoicesFromChildren propagates optgroup disabled and option ARIA attributes', function (): void {
    $groupedOption = makeTestContent(
        makeTestContentType('form_builder_option', []),
        new ContentInfo(['id' => 301, 'contentTypeId' => 301]),
        [],
        [
            'label' => new TextLineValue('Grouped'),
            'value' => new TextLineValue('grouped'),
            'selected' => new CheckboxValue(true),
            'aria_live' => new TextLineValue('polite'),
            'aria_selected' => new TextLineValue('true'),
        ],
    );
    $group = makeTestContent(
        makeTestContentType('form_builder_optgroup', []),
        new ContentInfo(['id' => 300, 'contentTypeId' => 300]),
        [],
        [
            'label' => new TextLineValue('Group A'),
            'disabled' => new CheckboxValue(true),
        ],
    );
    $plainOption = makeTestContent(
        makeTestContentType('form_builder_option', []),
        new ContentInfo(['id' => 302, 'contentTypeId' => 302]),
        [],
        [
            'label' => new TextLineValue('Plain'),
            'value' => new TextLineValue('plain'),
            'hidden' => new CheckboxValue(true),
            'aria_hidden' => new TextLineValue('true'),
            'aria_posinset' => new TextLineValue('2'),
        ],
    );

    $locationService = testMock(LocationService::class);
    $locationService->method('loadLocationChildren')->willReturnCallback(
        static function (Location $parent) use ($group, $groupedOption, $plainOption): LocationList {
            return $parent->getContent()->id === 300
                ? new LocationList(['locations' => [makeTestLocation($groupedOption)]])
                : new LocationList(['locations' => [makeTestLocation($group), makeTestLocation($plainOption)]]);
        },
    );

    $factory = new ContentFormFactory(
        testMock(ContentService::class),
        $locationService,
        testMock(ContentTypeService::class),
        testMock(FormFactoryInterface::class),
        testMock(TagAwareCacheInterface::class),
        new ConstraintResolver(),
    );

    $select = makeTestContent(
        makeTestContentType('form_builder_select', []),
        new ContentInfo(['id' => 299, 'contentTypeId' => 299]),
        [],
        [],
    );

    $method = new ReflectionMethod($factory, 'buildChoicesFromChildren');
    [$choices, $choiceAttr, $selected] = $method->invoke($factory, makeTestLocation($select));

    expect($choices)->toBe(['Group A' => ['Grouped' => 'grouped'], 'Plain' => 'plain'])
        ->and($selected)->toBe(['grouped'])
        // Disabled optgroup disables all its options; aria_selected suppressed by native selected.
        ->and($choiceAttr['grouped'])->toBe(['aria-live' => 'polite', 'disabled' => true])
        // aria_hidden suppressed by native hidden; aria_posinset kept.
        ->and($choiceAttr['plain'])->toBe(['aria-posinset' => '2']);
});

it('drops contradictory inputmode, pattern and aria values at render', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $contentType = testMock(ContentType::class);
    $contentType->method('getFieldDefinition')->willReturn(makeStringFieldDefinition());
    $contentTypeService->method('loadContentType')->willReturn($contentType);

    $content = makeRealContent([
        new Field(['fieldDefIdentifier' => 'form_builder_type', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('date')]),
        new Field(['fieldDefIdentifier' => 'form_builder_inputmode', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('email')]),
        new Field(['fieldDefIdentifier' => 'form_builder_pattern', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('^[0-9]+$')]),
        new Field(['fieldDefIdentifier' => 'form_builder_aria_valuemin', 'languageCode' => 'eng-GB', 'value' => new TextLineValue('0')]),
    ], 'form_builder_input');

    $method = new ReflectionMethod(makeBuildFieldOptionsFactory($contentTypeService), 'buildFieldOptions');
    $options = $method->invoke(makeBuildFieldOptionsFactory($contentTypeService), $content, \Symfony\Component\Form\Extension\Core\Type\TextType::class);

    expect($options['attr'])->not->toHaveKeys(['inputmode', 'pattern'])
        ->and($options['attr']['aria-valuemin'])->toBe('0');
});

it('maps datalist, output, progress and meter to native form types', function (): void {
    $method = new ReflectionMethod(makeContentFormFactory(), 'determineTypeClass');

    $make = static function (string $identifier) {
        $contentInfo = new ContentInfo(['id' => 1, 'contentTypeId' => 1, 'name' => 'Test', 'sectionId' => 1, 'currentVersionNo' => 1, 'published' => true, 'ownerId' => 1, 'modificationDate' => new DateTimeImmutable(), 'publishedDate' => new DateTimeImmutable(), 'remoteId' => 'test', 'mainLanguageCode' => 'eng-GB', 'status' => ContentInfo::STATUS_PUBLISHED, 'isHidden' => false]);

        return makeTestContent(makeTestContentType($identifier, []), $contentInfo, [], []);
    };
    expect($method->invoke(makeContentFormFactory(), $make('form_builder_datalist')))->toBe(\vardumper\IbexaFormBuilderBundle\Form\Type\DatalistType::class)
        ->and($method->invoke(makeContentFormFactory(), $make('form_builder_output')))->toBe(\vardumper\IbexaFormBuilderBundle\Form\Type\OutputType::class)
        ->and($method->invoke(makeContentFormFactory(), $make('form_builder_progress')))->toBe(\vardumper\IbexaFormBuilderBundle\Form\Type\ProgressType::class)
        ->and($method->invoke(makeContentFormFactory(), $make('form_builder_meter')))->toBe(\vardumper\IbexaFormBuilderBundle\Form\Type\MeterType::class);
});
