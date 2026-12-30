<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\Yaml\Yaml;
use vardumper\IbexaFormBuilderBundle\Menu\ConfigureMainMenuListener;

final class IbexaFormBuilderExtension extends Extension implements PrependExtensionInterface
{
    public function getAlias(): string
    {
        return 'vardumper_ibexa_form_builder';
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('ibexa_form_builder.from_email', $config['from_email']);

        $loader = new YamlFileLoader($container, new FileLocator(\dirname(__DIR__) . '/Resources/config'));
        $loader->load('services.yaml');

        $this->configureFormsMenu($container, $config['forms_location_id']);

        // Registered in load(), not prepend(): prepend() runs before every
        // extension's load(), so Ibexa's own FormBuilder extension would
        // overwrite these with its (uninstalled) /bundles/ibexaformbuilder/
        // icon paths. This bundle is registered after the core one, so
        // setting the parameters here wins.
        // All icons live in icons-sprite.svg as <symbol> definitions:
        // the Admin UI renders thumbnails via <use>, and symbols scale
        // to and center in the 20px viewport, unlike standalone SVG
        // documents (their width="1em" anchors them top-left, smaller).
        foreach ([
            'form' => 'form',
            'input' => 'input',
            'textarea' => 'textarea',
            'select' => 'select',
            'option' => 'option',
            'optgroup' => 'optgroup',
            'fieldset' => 'fieldset',
            'horizontal_group' => 'horizontal-group',
            'button' => 'button',
            'datalist' => 'datalist',
            'output' => 'output',
            'progress' => 'progress',
            'meter' => 'meter',
        ] as $shortIdentifier => $icon) {
            // Both scopes: the Admin UI resolves content_type thumbnails
            // for the admin_group siteaccess, which the core bundle's
            // Flex recipe configures with /bundles/ibexaformbuilder/
            // paths; 'default' covers front-end / no-siteaccess lookups.
            foreach (['default', 'admin_group'] as $scope) {
                $container->setParameter(
                    'ibexa.site_access.config.' . $scope . '.content_type.form_builder_' . $shortIdentifier,
                    ['thumbnail' => '/bundles/vardumperibexaformbuilder/icons/icons-sprite.svg#' . $icon],
                );
            }
        }
    }

    /**
     * Adds the "Forms" main-menu item only when Ibexa's own
     * FormBuilderBundle is not registered — it adds the item itself.
     * Without it, expose the bundle's forms_location_id (default 55,
     * the same default the core bundle ships) as the
     * form_builder.forms_location_id site-access parameter.
     *
     * This is deliberately a bundle config option rather than
     * ibexa.system.*.form_builder.*: that config node only exists
     * when the core FormBuilderBundle registers it.
     */
    private function configureFormsMenu(ContainerBuilder $container, int $formsLocationId): void
    {
        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];
        if (\in_array('Ibexa\Bundle\FormBuilder\IbexaFormBuilderBundle', $bundles, true)) {
            $container->removeDefinition(ConfigureMainMenuListener::class);

            return;
        }

        foreach (['default', 'admin_group'] as $scope) {
            $container->setParameter(
                'ibexa.site_access.config.' . $scope . '.form_builder.forms_location_id',
                $formsLocationId,
            );
        }

        // Keep the content structure rooted at the Forms container when
        // browsing inside it: without this, opening a form switches the
        // structure view to that form's subtree and the Forms folder
        // disappears until the Forms menu item is clicked again.
        $rootIdsParameter = 'ibexa.site_access.config.admin_group.content_tree_module.contextual_tree_root_location_ids';
        $rootIds = $container->hasParameter($rootIdsParameter)
            ? (array) $container->getParameter($rootIdsParameter)
            : [];
        if (!\in_array($formsLocationId, $rootIds, true)) {
            $rootIds[] = $formsLocationId;
            $container->setParameter($rootIdsParameter, $rootIds);
        }
    }

    public function prepend(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('twig', [
            'paths' => [
                \dirname(__DIR__) . '/Resources/views' => 'VardumperIbexaFormBuilderBundle',
            ],
        ]);

        $container->prependExtensionConfig('doctrine', [
            'orm' => [
                'mappings' => [
                    'IbexaFormBuilder' => [
                        'is_bundle' => false,
                        'type' => 'attribute',
                        'dir' => \dirname(__DIR__) . '/Entity',
                        'prefix' => 'vardumper\IbexaFormBuilderBundle\Entity',
                        'alias' => 'IbexaFormBuilder',
                    ],
                ],
            ],
        ]);

        // Page Builder block (issue #28): only meaningful on
        // Enterprise installs with ibexa_fieldtype_page; prepended
        // config for an unregistered extension is ignored by Symfony.
        $blocksFile = \dirname(__DIR__) . '/Resources/config/blocks.yaml';
        $container->prependExtensionConfig('ibexa_fieldtype_page', Yaml::parseFile($blocksFile));
        $container->addResource(new FileResource($blocksFile));

        // UDW configuration restricting the block's embed picker to
        // form_builder_form content types (mirrors ibexa/form-builder).
        $udwFile = \dirname(__DIR__) . '/Resources/config/universal_discovery_widget.yaml';
        $container->prependExtensionConfig('ibexa', Yaml::parseFile($udwFile));
        $container->addResource(new FileResource($udwFile));

        // Front-end view for form_builder_form content: render the
        // actual form on its URL alias instead of the generic field
        // dump. Prepended (not loaded) so it merges with the theme's
        // content_view definitions.
        $viewsFile = \dirname(__DIR__) . '/Resources/config/views.yaml';
        $container->prependExtensionConfig('ibexa', Yaml::parseFile($viewsFile));
        $container->addResource(new FileResource($viewsFile));
    }
}
