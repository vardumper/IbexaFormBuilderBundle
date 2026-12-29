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
    }

    public function prepend(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('twig', [
            'paths' => [
                \dirname(__DIR__) . '/Resources/views' => 'VardumperIbexaFormBuilderBundle',
            ],
        ]);

        foreach ([
            'form' => 'form-check-square',
            'input' => 'form-input',
            'textarea' => 'form-input-multi-line',
            'select' => 'form-dropdown',
            'option' => 'list-bullet',
            'optgroup' => 'list-content',
            'fieldset' => 'form-data',
            'horizontal_group' => 'form-check-list',
            'button' => 'send',
            'datalist' => 'list-number',
            'output' => 'file-text',
            'progress' => 'chart-gauges',
            'meter' => 'chart-gauges',
        ] as $shortIdentifier => $icon) {
            $container->setParameter(
                'ibexa.site_access.config.default.content_type.form_builder_' . $shortIdentifier . '.thumbnail',
                '/bundles/ibexaadminuiassets/vendors/ids-assets/dist/img/all-icons.svg#' . $icon,
            );
        }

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
