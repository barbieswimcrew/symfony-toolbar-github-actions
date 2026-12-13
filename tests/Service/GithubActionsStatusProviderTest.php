<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Tests\Service;

use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsClientInterface;
use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsStatusProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GithubActionsStatusProviderTest extends TestCase
{
    public function testMapsRunningWorkflows(): void
    {
        $client = $this->createMock(GithubActionsClientInterface::class);
        $client->method('fetchStatus')->willReturn([
            'configured' => true,
            'repository' => 'owner/repo',
            'error' => null,
            'active_runs' => [
                ['name' => 'CI', 'status' => 'in_progress'],
            ],
            'latest_run' => ['name' => 'CI', 'status' => 'in_progress', 'conclusion' => null],
            'fetched_at' => '2026-01-01T00:00:00+00:00',
        ]);

        $status = (new GithubActionsStatusProvider($client))->getStatus();

        self::assertSame('running', $status['status']);
        self::assertSame('yellow', $status['status_color']);
        self::assertSame(1, $status['active_count']);
    }

    #[DataProvider('provideConclusions')]
    public function testMapsLatestConclusion(string $conclusion, string $expectedStatus, string $expectedColor): void
    {
        $client = $this->createMock(GithubActionsClientInterface::class);
        $client->method('fetchStatus')->willReturn([
            'configured' => true,
            'repository' => 'owner/repo',
            'error' => null,
            'active_runs' => [],
            'latest_run' => [
                'name' => 'CI',
                'status' => 'completed',
                'conclusion' => $conclusion,
            ],
            'fetched_at' => '2026-01-01T00:00:00+00:00',
        ]);

        $status = (new GithubActionsStatusProvider($client))->getStatus();

        self::assertSame($expectedStatus, $status['status']);
        self::assertSame($expectedColor, $status['status_color']);
        self::assertSame(0, $status['active_count']);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string}>
     */
    public static function provideConclusions(): iterable
    {
        yield 'success' => ['success', 'success', 'green'];
        yield 'failure' => ['failure', 'failure', 'red'];
        yield 'timed_out' => ['timed_out', 'failure', 'red'];
        yield 'cancelled' => ['cancelled', 'neutral', 'normal'];
        yield 'skipped' => ['skipped', 'neutral', 'normal'];
    }

    public function testMapsApiError(): void
    {
        $client = $this->createMock(GithubActionsClientInterface::class);
        $client->method('fetchStatus')->willReturn([
            'configured' => true,
            'repository' => 'owner/repo',
            'error' => 'HTTP 401',
            'active_runs' => [],
            'latest_run' => null,
            'fetched_at' => '2026-01-01T00:00:00+00:00',
        ]);

        $status = (new GithubActionsStatusProvider($client))->getStatus();

        self::assertSame('error', $status['status']);
        self::assertSame('red', $status['status_color']);
    }

    public function testMapsIdleWhenNoRuns(): void
    {
        $client = $this->createMock(GithubActionsClientInterface::class);
        $client->method('fetchStatus')->willReturn([
            'configured' => true,
            'repository' => 'owner/repo',
            'error' => null,
            'active_runs' => [],
            'latest_run' => null,
            'fetched_at' => '2026-01-01T00:00:00+00:00',
        ]);

        $status = (new GithubActionsStatusProvider($client))->getStatus();

        self::assertSame('idle', $status['status']);
        self::assertSame('normal', $status['status_color']);
    }
}
