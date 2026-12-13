<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Controller;

use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsStatusProviderInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class GithubActionsStatusController
{
    public function __construct(
        private readonly GithubActionsStatusProviderInterface $statusProvider,
    ) {
    }

    #[Route(
        '/_wdt/github-actions/status',
        name: 'github_actions_toolbar_status',
        methods: ['GET'],
        defaults: [
            // Shopware route scope (ignored by plain Symfony); default scope allows `/_wdt/*`
            '_routeScope' => ['default'],
        ],
    )]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse($this->statusProvider->getStatus());
    }
}
