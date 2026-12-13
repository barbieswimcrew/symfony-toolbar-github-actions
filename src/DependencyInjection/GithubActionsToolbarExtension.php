<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\DependencyInjection;

use Barbieswimcrew\GithubActionsToolbar\Controller\GithubActionsStatusController;
use Barbieswimcrew\GithubActionsToolbar\DataCollector\GithubActionsCollector;
use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsClient;
use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsStatusProvider;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;

final class GithubActionsToolbarExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        if (!$config['enabled']) {
            return;
        }

        $loader = new YamlFileLoader($container, new FileLocator(\dirname(__DIR__).'/Resources/config'));
        $loader->load('services.yaml');

        $container->getDefinition(GithubActionsClient::class)
            ->setArgument('$repository', $config['repository'])
            ->setArgument('$token', $config['token'])
            ->setArgument('$cacheTtl', $config['cache_ttl'])
            ->setArgument('$perPage', $config['per_page']);

        if ($container->hasDefinition('cache.app')) {
            $container->getDefinition(GithubActionsClient::class)
                ->setArgument('$cache', new Reference('cache.app'));
        }

        $container->getDefinition(GithubActionsStatusProvider::class)
            ->setArgument('$client', new Reference(GithubActionsClient::class));

        $container->getDefinition(GithubActionsCollector::class)
            ->setArgument('$statusProvider', new Reference(GithubActionsStatusProvider::class))
            ->setArgument('$pollInterval', $config['poll_interval']);

        $container->getDefinition(GithubActionsStatusController::class)
            ->setArgument('$statusProvider', new Reference(GithubActionsStatusProvider::class));
    }

    public function getAlias(): string
    {
        return 'github_actions_toolbar';
    }
}
