<?php

declare(strict_types=1);

use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentTypeGroup;
use Ibexa\Core\Base\Exceptions\NotFoundException as ConcreteNotFoundException;
use Symfony\Component\Console\Tester\CommandTester;
use vardumper\IbexaFormBuilderBundle\Command\InstallContentTypesCommand;

it('has the correct console command name', function (): void {
    $command = new InstallContentTypesCommand(
        testMock(ContentTypeService::class),
        testMock(Repository::class),
    );

    expect($command->getName())->toBe('ibexa:form-builder:install-content-types');
});

it('patches all content types that already exist when overwrite is not requested', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $repository = testMock(Repository::class);

    $contentTypeService
        ->method('loadContentTypeGroupByIdentifier')
        ->willReturn(testMock(ContentTypeGroup::class));

    $contentTypeService
        ->method('loadContentTypeByIdentifier')
        ->willReturn(testMock(ContentType::class));

    $repository->method('sudo')->willReturnCallback(function (callable $callback) {
        return $callback();
    });

    $command = new InstallContentTypesCommand($contentTypeService, $repository);
    $tester = new CommandTester($command);
    $exit = $tester->execute([]);

    expect($exit)->toBe(0)
        ->and($tester->getDisplay())->toContain('Patched content type')
        ->and($tester->getDisplay())->toContain('All form builder content types have been installed.');
});

it('creates all content types when none exist', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $repository = testMock(Repository::class);

    $contentTypeService
        ->method('loadContentTypeGroupByIdentifier')
        ->willReturn(testMock(ContentTypeGroup::class));

    $contentTypeService
        ->method('loadContentTypeByIdentifier')
        ->willThrowException(new ConcreteNotFoundException('content type', ['identifier' => 'form_builder_form']));

    $repository->method('sudo')->willReturnCallback(function (callable $callback) {
        return $callback();
    });

    $command = new InstallContentTypesCommand($contentTypeService, $repository);
    $tester = new CommandTester($command);
    $exit = $tester->execute([]);

    expect($exit)->toBe(0)
        ->and($tester->getDisplay())->toContain('All form builder content types have been installed.');
});

it('creates a new content type group when the group does not exist', function (): void {
    $contentTypeService = testMock(ContentTypeService::class);
    $repository = testMock(Repository::class);

    $contentTypeService
        ->method('loadContentTypeGroupByIdentifier')
        ->willThrowException(new ConcreteNotFoundException('content type group', ['identifier' => 'Form Builder']));

    $contentTypeService
        ->method('newContentTypeGroupCreateStruct')
        ->willReturn(testMock(\Ibexa\Contracts\Core\Repository\Values\ContentType\ContentTypeGroupCreateStruct::class));

    $contentTypeService
        ->method('createContentTypeGroup')
        ->willReturn(testMock(ContentTypeGroup::class));

    $contentTypeService
        ->method('loadContentTypeByIdentifier')
        ->willReturn(testMock(ContentType::class));

    $repository->method('sudo')->willReturnCallback(function (callable $callback) {
        return $callback();
    });

    $command = new InstallContentTypesCommand($contentTypeService, $repository);
    $tester = new CommandTester($command);
    $exit = $tester->execute([]);

    expect($exit)->toBe(0)
        ->and($tester->getDisplay())->toContain('Content type group')
        ->and($tester->getDisplay())->toContain('not found — creating');
});

it('orders field definitions Identity → type-specific → HTML → Accessibility → Advanced', function (): void {
    $command = new InstallContentTypesCommand(
        testMock(ContentTypeService::class),
        testMock(Repository::class),
    );

    $method = new ReflectionMethod($command, 'getContentTypeDefinitions');
    $definitions = $method->invoke($command);

    $keys = static fn (string $type): array => array_keys($definitions[$type]['fields']);

    // Form: submission settings are the main content, before HTML/ARIA/escape hatches.
    expect(array_slice($keys('form'), 0, 3))->toBe(['form_builder_name', 'form_builder_method', 'form_builder_submission_action'])
        ->and(array_slice($keys('form'), -2))->toBe(['form_builder_data_attributes', 'form_builder_alpine_attributes']);

    // Input: identity/presentation first, ARIA after the HTML block, escape hatches last.
    $input = $keys('input');
    expect(array_slice($input, 0, 5))->toBe(['form_builder_name', 'form_builder_label', 'form_builder_helper_text', 'form_builder_order', 'form_builder_hide_label'])
        ->and(array_slice($input, -2))->toBe(['form_builder_data_attributes', 'form_builder_alpine_attributes'])
        ->and(array_search('form_builder_role', $input, true))->toBeGreaterThan(array_search('form_builder_hidden', $input, true))
        ->and(array_search('form_builder_data_attributes', $input, true))->toBeGreaterThan(array_search('form_builder_role', $input, true));
});
