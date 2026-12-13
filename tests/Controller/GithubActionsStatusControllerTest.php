<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Tests\Controller;

use Barbieswimcrew\GithubActionsToolbar\Controller\GithubActionsStatusController;
use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsStatusProviderInterface;
use PHPUnit\Framework\TestCase;

final class GithubActionsStatusControllerTest extends TestCase
{
    public function testReturnsJsonStatusPayload(): void
    {
        $payload = [
            'configured' => true,
            'repository' => 'owner/repo',
            'error' => null,
            'active_runs' => [],
            'latest_run' => null,
            'fetched_at' => '2026-01-01T00:00:00+00:00',
            'active_count' => 0,
            'status' => 'idle',
            'status_color' => 'normal',
        ];

        $provider = $this->createMock(GithubActionsStatusProviderInterface::class);
        $provider->method('getStatus')->willReturn($payload);

        $response = (new GithubActionsStatusController($provider))();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($payload, json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR));
    }
}
