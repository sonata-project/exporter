<?php

declare(strict_types=1);

/*
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sonata\Exporter\Bridge\Symfony\DependencyInjection;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * @author Grégoire Paris <postmaster@greg0ire.fr>
 */
final class Configuration implements ConfigurationInterface
{
    private const FILENAME_DEPRECATION = 'The "%node%" option of "%path%" is deprecated and will be removed in 4.0.'
        .' The exporter service streams the export into the HTTP response, which only works with the default "php://output".'
        .' A path to a file breaks the exporter service from the second request on. Remove the option.';

    /**
     * @return TreeBuilder<'array'>
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('sonata_exporter');

        $treeBuilder
            ->getRootNode()
            ->children()
                ->arrayNode('exporter')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('default_writers')
                            ->defaultValue($this->getDefaultWriters())
                            ->prototype('scalar')->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('writers')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('csv')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'sonata-project/exporter',
                                        '3.x',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                ->scalarNode('delimiter')
                                    ->defaultValue(',')
                                    ->info('delimits csv values')
                                ->end()
                                ->scalarNode('enclosure')
                                    ->defaultValue('"')
                                    ->info('will be used when a value contains the delimiter')
                                ->end()
                                ->scalarNode('escape')
                                    ->defaultValue('\\')
                                    ->info('will be used when a value contains the enclosure')
                                ->end()
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('add column names as the first line')
                                ->end()
                                ->booleanNode('with_bom')
                                    ->defaultValue(false)
                                    ->info('include the byte order mark')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('json')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'sonata-project/exporter',
                                        '3.x',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('xls')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'sonata-project/exporter',
                                        '3.x',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('add column names as the first line')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('xlsx')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'sonata-project/exporter',
                                        '3.x',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('add column names as the first line')
                                ->end()
                                ->booleanNode('show_filters')
                                    ->defaultValue(true)
                                    ->info('add filters in the first line')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('xml')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // NEXT_MAJOR: Remove the "filename" option.
                                ->scalarNode('filename')
                                    ->defaultValue('php://output')
                                    ->info('path to the output file')
                                    ->setDeprecated(
                                        'sonata-project/exporter',
                                        '3.x',
                                        self::FILENAME_DEPRECATION
                                    )
                                ->end()
                                // NEXT_MAJOR: Remove the "show_headers" option of the XML writer.
                                ->booleanNode('show_headers')
                                    ->defaultValue(true)
                                    ->info('has no effect, the XML writer always uses the column names')
                                    ->setDeprecated(
                                        'sonata-project/exporter',
                                        '3.x',
                                        'The "%node%" option of "%path%" is deprecated and has no effect, the XML writer always uses the column names. Remove it.'
                                    )
                                ->end()
                                ->scalarNode('main_element')
                                    ->defaultValue('datas')
                                    ->info('name of the wrapping element')
                                ->end()
                                ->scalarNode('child_element')
                                    ->defaultValue('data')
                                    ->info('name of elements corresponding to rows')
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }

    /**
     * @return string[]
     */
    private function getDefaultWriters(): array
    {
        $fields = ['csv', 'json', 'xls', 'xml'];

        if (class_exists(Spreadsheet::class)) {
            $fields[] = 'xlsx';
        }

        return $fields;
    }
}
