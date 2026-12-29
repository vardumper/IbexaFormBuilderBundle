<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use vardumper\IbexaFormBuilderBundle\DependencyInjection\IbexaFormBuilderExtension;

it('sets the ibexa_form_builder.from_email container parameter', function () {
    $container = new ContainerBuilder();
    $extension = new IbexaFormBuilderExtension();
    $extension->load([['from_email' => 'test@example.com']], $container);
    expect($container->getParameter('ibexa_form_builder.from_email'))->toBe('test@example.com');
});

it('sets empty from_email by default', function () {
    $container = new ContainerBuilder();
    $extension = new IbexaFormBuilderExtension();
    $extension->load([[]], $container);
    expect($container->getParameter('ibexa_form_builder.from_email'))->toBe('');
});

it('prepend() registers twig path for IbexaFormBuilderBundle', function () {
    $container = new ContainerBuilder();
    $extension = new IbexaFormBuilderExtension();
    $extension->prepend($container);

    $twigConfigs = $container->getExtensionConfig('twig');
    $paths = array_merge(...array_column($twigConfigs, 'paths'));

    expect(in_array('VardumperIbexaFormBuilderBundle', array_values($paths), true))->toBeTrue();
});

it('registers the Forms menu listener and default forms_location_id without the core FormBuilderBundle', function () {
    $container = new ContainerBuilder();
    $container->setParameter('kernel.bundles', ['VardumperIbexaFormBuilderBundle' => 'vardumper\IbexaFormBuilderBundle\VardumperIbexaFormBuilderBundle']);
    (new IbexaFormBuilderExtension())->load([[]], $container);

    expect($container->hasDefinition('vardumper\IbexaFormBuilderBundle\Menu\ConfigureMainMenuListener'))->toBeTrue()
        ->and($container->getParameter('ibexa.site_access.config.default.form_builder.forms_location_id'))->toBe(55)
        ->and($container->getParameter('ibexa.site_access.config.admin_group.form_builder.forms_location_id'))->toBe(55);
});

it('removes the Forms menu listener when the core FormBuilderBundle is registered', function () {
    $container = new ContainerBuilder();
    $container->setParameter('kernel.bundles', [
        'IbexaFormBuilderBundle' => 'Ibexa\Bundle\FormBuilder\IbexaFormBuilderBundle',
        'VardumperIbexaFormBuilderBundle' => 'vardumper\IbexaFormBuilderBundle\VardumperIbexaFormBuilderBundle',
    ]);
    (new IbexaFormBuilderExtension())->load([[]], $container);

    expect($container->hasDefinition('vardumper\IbexaFormBuilderBundle\Menu\ConfigureMainMenuListener'))->toBeFalse()
        ->and($container->hasParameter('ibexa.site_access.config.default.form_builder.forms_location_id'))->toBeFalse();
});

it('does not override an already configured forms_location_id', function () {
    $container = new ContainerBuilder();
    $container->setParameter('kernel.bundles', []);
    $container->setParameter('ibexa.site_access.config.default.form_builder.forms_location_id', 42);
    (new IbexaFormBuilderExtension())->load([[]], $container);

    expect($container->getParameter('ibexa.site_access.config.default.form_builder.forms_location_id'))->toBe(42)
        ->and($container->getParameter('ibexa.site_access.config.admin_group.form_builder.forms_location_id'))->toBe(55);
});

it('prepend() registers doctrine ORM attribute mapping for IbexaFormBuilder', function () {
    $container = new ContainerBuilder();
    $extension = new IbexaFormBuilderExtension();
    $extension->prepend($container);

    $doctrineConfigs = $container->getExtensionConfig('doctrine');
    $mappings = array_merge(...array_column(array_column($doctrineConfigs, 'orm'), 'mappings'));

    expect($mappings)->toHaveKey('IbexaFormBuilder')
        ->and($mappings['IbexaFormBuilder']['type'])->toBe('attribute')
        ->and($mappings['IbexaFormBuilder']['alias'])->toBe('IbexaFormBuilder');
});
