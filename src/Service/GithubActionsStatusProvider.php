<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Service;

final class GithubActionsStatusProvider implements GithubActionsStatusProviderInterface
{
    public function __construct(
        private readonly GithubActionsClientInterface $client,
    ) {
    }

    /**
     * @return array{
     *     configured: bool,
     *     repository: ?string,
     *     error: ?string,
     *     active_runs: list<array<string, mixed>>,
     *     latest_run: ?array<string, mixed>,
     *     fetched_at: ?string,
     *     active_count: int,
     *     status: string,
     *     status_color: string
     * }
     */
    public function getStatus(): array
    {
        $status = $this->client->fetchStatus();
        $activeCount = \count($status['active_runs']);
        $label = $this->resolveStatusLabel($status['error'], $activeCount, $status['latest_run']);

        return [
            'configured' => $status['configured'],
            'repository' => $status['repository'],
            'error' => $status['error'],
            'active_runs' => $status['active_runs'],
            'latest_run' => $status['latest_run'],
            'fetched_at' => $status['fetched_at'],
            'active_count' => $activeCount,
            'status' => $label,
            'status_color' => $this->resolveStatusColor($label),
        ];
    }

    /**
     * @param array<string, mixed>|null $latestRun
     */
    private function resolveStatusLabel(?string $error, int $activeCount, ?array $latestRun): string
    {
        if ($error !== null) {
            return 'error';
        }

        if ($activeCount > 0) {
            return 'running';
        }

        if ($latestRun === null) {
            return 'idle';
        }

        return match ($latestRun['conclusion'] ?? null) {
            'success' => 'success',
            'failure', 'timed_out', 'action_required' => 'failure',
            'cancelled', 'skipped', 'neutral', 'stale' => 'neutral',
            default => 'idle',
        };
    }

    private function resolveStatusColor(string $status): string
    {
        return match ($status) {
            'running' => 'yellow',
            'success' => 'green',
            'failure', 'error' => 'red',
            default => 'normal',
        };
    }
}
