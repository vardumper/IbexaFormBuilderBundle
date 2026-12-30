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

it('uses a custom forms_location_id from bundle config', function () {
    $container = new ContainerBuilder();
    $container->setParameter('kernel.bundles', []);
    (new IbexaFormBuilderExtension())->load([['forms_location_id' => 54]], $container);

    expect($container->getParameter('ibexa.site_access.config.default.form_builder.forms_location_id'))->toBe(54)
        ->and($container->getParameter('ibexa.site_access.config.admin_group.form_builder.forms_location_id'))->toBe(54);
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

it('prepend() registers a front-end full view rendering the form', function () {
    $container = new ContainerBuilder();
    (new IbexaFormBuilderExtension())->prepend($container);

    $view = null;
    foreach ($container->getExtensionConfig('ibexa') as $config) {
        $view ??= $config['system']['default']['content_view']['full']['form_builder_form'] ?? null;
    }

    expect($view['template'])
        ->toBe('@VardumperIbexaFormBuilderBundle/content/full.html.twig')
        ->and($view['match'])
        ->toBe(['\Ibexa\Core\MVC\Symfony\Matcher\ContentBased\Identifier\ContentType' => ['form_builder_form']]);
});

it('prepend() registers a Page Builder block for form_builder_form', function () {
    $container = new ContainerBuilder();
    (new IbexaFormBuilderExtension())->prepend($container);

    $configs = $container->getExtensionConfig('ibexa_fieldtype_page');
    $blocks = array_merge(...array_column($configs, 'blocks'));

    expect($blocks)->toHaveKey('form_builder_form')
        ->and($blocks['form_builder_form']['name'])->toBe('Form Builder Form')
        ->and($blocks['form_builder_form']['thumbnail'])->toBe('/bundles/vardumperibexaformbuilder/icons/icons-sprite.svg#form')
        ->and($blocks['form_builder_form']['attributes']['contentId']['type'])->toBe('embed')
        ->and($blocks['form_builder_form']['attributes']['contentId']['options']['udw_config_name'])->toBe('form_builder_form')
        ->and($blocks['form_builder_form']['views']['default']['template'])->toBe('@VardumperIbexaFormBuilderBundle/page_builder/form_builder_form.html.twig');

    $ibexaConfigs = $container->getExtensionConfig('ibexa');
    $udw = array_merge(...array_column($ibexaConfigs, 'system'));
    expect($udw['default']['universal_discovery_widget_module']['configuration']['form_builder_form']['allowed_content_types'])->toBe(['form_builder_form']);
});
