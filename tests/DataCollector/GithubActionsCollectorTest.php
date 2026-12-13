<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Tests\DataCollector;

use Barbieswimcrew\GithubActionsToolbar\DataCollector\GithubActionsCollector;
use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsStatusProviderInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class GithubActionsCollectorTest extends TestCase
{
    public function testLateCollectStoresProviderPayload(): void
    {
        $provider = $this->createMock(GithubActionsStatusProviderInterface::class);
        $provider->method('getStatus')->willReturn([
            'configured' => true,
            'repository' => 'owner/repo',
            'error' => null,
            'active_runs' => [],
            'latest_run' => [
                'name' => 'CI',
                'status' => 'completed',
                'conclusion' => 'success',
                'html_url' => 'https://example.test',
                'head_branch' => 'main',
            ],
            'fetched_at' => '2026-01-01T00:00:00+00:00',
            'active_count' => 0,
            'status' => 'success',
            'status_color' => 'green',
        ]);

        $collector = new GithubActionsCollector($provider, pollInterval: 15);
        $collector->collect(new Request(), new Response());
        $collector->lateCollect();

        self::assertSame('barbieswimcrew.github_actions', $collector->getName());
        self::assertSame('@GithubActionsToolbar/Collector/github_actions.html.twig', GithubActionsCollector::getTemplate());
        self::assertTrue($collector->isConfigured());
        self::assertSame('owner/repo', $collector->getRepository());
        self::assertNull($collector->getError());
        self::assertSame(0, $collector->getActiveCount());
        self::assertSame('success', $collector->getStatusLabel());
        self::assertSame('green', $collector->getStatusColor());
        self::assertSame(15, $collector->getPollInterval());
        self::assertSame('CI', $collector->getLatestRun()['name'] ?? null);
    }
}
