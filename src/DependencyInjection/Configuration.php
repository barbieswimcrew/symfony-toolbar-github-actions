<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('github_actions_toolbar');

        $treeBuilder->getRootNode()
            ->children()
                ->booleanNode('enabled')
                    ->defaultTrue()
                    ->info('Enable or disable the GitHub Actions toolbar collector.')
                ->end()
                ->scalarNode('repository')
                    ->defaultNull()
                    ->info('GitHub repository in owner/name format (e.g. barbieswimcrew/amplid.com).')
                ->end()
                ->scalarNode('token')
                    ->defaultNull()
                    ->info('GitHub personal access token with actions:read (and repo for private repos).')
                ->end()
                ->integerNode('cache_ttl')
                    ->defaultValue(30)
                    ->min(0)
                    ->info('Seconds to cache GitHub API responses.')
                ->end()
                ->integerNode('per_page')
                    ->defaultValue(15)
                    ->min(1)
                    ->max(100)
                    ->info('Number of recent workflow runs to fetch.')
                ->end()
                ->integerNode('poll_interval')
                    ->defaultValue(10)
                    ->min(0)
                    ->info('Seconds between live toolbar status polls (0 disables polling).')
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
