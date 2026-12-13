<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\DataCollector;

use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsStatusProviderInterface;
use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\LateDataCollectorInterface;

final class GithubActionsCollector extends AbstractDataCollector implements LateDataCollectorInterface
{
    public function __construct(
        private readonly GithubActionsStatusProviderInterface $statusProvider,
        private readonly int $pollInterval = 10,
    ) {
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        // Collected late so the toolbar does not block the main request path unnecessarily.
    }

    public function lateCollect(): void
    {
        $status = $this->statusProvider->getStatus();

        $this->data = [
            'configured' => $status['configured'],
            'repository' => $status['repository'],
            'error' => $status['error'],
            'active_runs' => $status['active_runs'],
            'latest_run' => $status['latest_run'],
            'fetched_at' => $status['fetched_at'],
            'active_count' => $status['active_count'],
            'status' => $status['status'],
            'status_color' => $status['status_color'],
            'poll_interval' => $this->pollInterval,
        ];
    }

    public function getName(): string
    {
        return 'barbieswimcrew.github_actions';
    }

    public static function getTemplate(): ?string
    {
        return '@GithubActionsToolbar/Collector/github_actions.html.twig';
    }

    public function isConfigured(): bool
    {
        return (bool) ($this->data['configured'] ?? false);
    }

    public function getRepository(): ?string
    {
        $repository = $this->data['repository'] ?? null;

        return \is_string($repository) ? $repository : null;
    }

    public function getError(): ?string
    {
        $error = $this->data['error'] ?? null;

        return \is_string($error) ? $error : null;
    }

    public function getActiveCount(): int
    {
        return (int) ($this->data['active_count'] ?? 0);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getActiveRuns(): array
    {
        $runs = $this->data['active_runs'] ?? [];

        return \is_array($runs) ? array_values($runs) : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLatestRun(): ?array
    {
        $run = $this->data['latest_run'] ?? null;

        return \is_array($run) ? $run : null;
    }

    public function getFetchedAt(): ?string
    {
        $fetchedAt = $this->data['fetched_at'] ?? null;

        return \is_string($fetchedAt) ? $fetchedAt : null;
    }

    public function getStatusLabel(): string
    {
        $status = $this->data['status'] ?? null;

        return \is_string($status) ? $status : 'idle';
    }

    public function getStatusColor(): string
    {
        $color = $this->data['status_color'] ?? null;

        return \is_string($color) && $color !== '' ? $color : 'normal';
    }

    public function getPollInterval(): int
    {
        return (int) ($this->data['poll_interval'] ?? $this->pollInterval);
    }

    public function reset(): void
    {
        $this->data = [];
    }
}
