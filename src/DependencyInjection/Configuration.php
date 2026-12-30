<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('vardumper_ibexa_form_builder');

        $treeBuilder->getRootNode()
            ->children()
            ->scalarNode('from_email')
            ->defaultValue('')
            ->end()
            ->integerNode('forms_location_id')
            ->defaultValue(55)
            ->min(1)
            ->info('Location ID of the "Forms" container linked from the Admin UI main menu. Only used when Ibexa\'s own FormBuilderBundle is not registered.')
            ->end()
            ->booleanNode('render_form_as_content')
            ->defaultTrue()
            ->info('Render form_builder_form content as the actual form on front-end content URLs (e.g. /forms/<slug>). Set to false to keep forms embed-only via render_form() / the Page Builder block.')
            ->end()
            ->end();

        return $treeBuilder;
    }
}
