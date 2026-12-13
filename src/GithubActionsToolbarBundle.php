<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar;

use Barbieswimcrew\GithubActionsToolbar\DependencyInjection\GithubActionsToolbarExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class GithubActionsToolbarBundle extends AbstractBundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function getContainerExtension(): ?ExtensionInterface
    {
        return new GithubActionsToolbarExtension();
    }
}
