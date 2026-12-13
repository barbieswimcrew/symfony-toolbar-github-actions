<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Service;

interface GithubActionsStatusProviderInterface
{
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
    public function getStatus(): array;
}
