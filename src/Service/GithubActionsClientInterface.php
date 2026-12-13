<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Service;

interface GithubActionsClientInterface
{
    /**
     * @return array{
     *     configured: bool,
     *     repository: ?string,
     *     error: ?string,
     *     active_runs: list<array<string, mixed>>,
     *     latest_run: ?array<string, mixed>,
     *     fetched_at: ?string
     * }
     */
    public function fetchStatus(): array;
}
