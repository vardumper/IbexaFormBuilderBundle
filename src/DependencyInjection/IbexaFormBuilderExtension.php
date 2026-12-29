<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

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
    }
}
