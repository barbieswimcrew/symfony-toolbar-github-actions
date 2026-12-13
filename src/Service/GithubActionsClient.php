<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Service;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class GithubActionsClient implements GithubActionsClientInterface
{
    private const ACTIVE_STATUSES = ['queued', 'in_progress', 'waiting', 'requested', 'pending'];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?string $repository,
        private readonly ?string $token,
        private readonly int $cacheTtl = 30,
        private readonly int $perPage = 15,
        private readonly ?CacheItemPoolInterface $cache = null,
    ) {
    }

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
    public function fetchStatus(): array
    {
        $empty = [
            'configured' => false,
            'repository' => $this->repository,
            'error' => null,
            'active_runs' => [],
            'latest_run' => null,
            'fetched_at' => null,
        ];

        if ($this->repository === null || $this->repository === '') {
            $empty['error'] = 'Repository is not configured (github_actions_toolbar.repository).';

            return $empty;
        }

        if (!preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $this->repository)) {
            $empty['error'] = sprintf('Invalid repository format "%s". Expected owner/name.', $this->repository);

            return $empty;
        }

        if ($this->token === null || $this->token === '') {
            $empty['error'] = 'GitHub token is missing (github_actions_toolbar.token / GITHUB_TOKEN).';

            return $empty;
        }

        $cacheKey = 'github_actions_toolbar.'.md5($this->repository);
        if ($this->cache !== null && $this->cacheTtl > 0) {
            $item = $this->cache->getItem($cacheKey);
            if ($item->isHit()) {
                /** @var array{configured: bool, repository: ?string, error: ?string, active_runs: list<array<string, mixed>>, latest_run: ?array<string, mixed>, fetched_at: ?string} $cached */
                $cached = $item->get();

                return $cached;
            }
        }

        try {
            $response = $this->httpClient->request('GET', sprintf('https://api.github.com/repos/%s/actions/runs', $this->repository), [
                'query' => [
                    'per_page' => $this->perPage,
                ],
                'headers' => [
                    'Accept' => 'application/vnd.github+json',
                    'Authorization' => 'Bearer '.$this->token,
                    'X-GitHub-Api-Version' => '2022-11-28',
                    'User-Agent' => 'symfony-toolbar-github-actions',
                ],
            ]);

            /** @var array{workflow_runs?: list<array<string, mixed>>} $payload */
            $payload = $response->toArray(false);
            $runs = $payload['workflow_runs'] ?? [];

            $normalized = [];
            foreach ($runs as $run) {
                $normalized[] = $this->normalizeRun($run);
            }

            $active = array_values(array_filter(
                $normalized,
                static fn (array $run): bool => \in_array($run['status'], self::ACTIVE_STATUSES, true),
            ));

            $result = [
                'configured' => true,
                'repository' => $this->repository,
                'error' => null,
                'active_runs' => $active,
                'latest_run' => $normalized[0] ?? null,
                'fetched_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            ];
        } catch (ExceptionInterface|\Throwable $exception) {
            $result = [
                'configured' => true,
                'repository' => $this->repository,
                'error' => $exception->getMessage(),
                'active_runs' => [],
                'latest_run' => null,
                'fetched_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            ];
        }

        if ($this->cache !== null && $this->cacheTtl > 0) {
            $item = $this->cache->getItem($cacheKey);
            $item->set($result);
            $item->expiresAfter($this->cacheTtl);
            $this->cache->save($item);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $run
     *
     * @return array{
     *     id: int|null,
     *     name: string,
     *     display_title: string,
     *     status: string,
     *     conclusion: ?string,
     *     html_url: string,
     *     head_branch: string,
     *     event: string,
     *     created_at: ?string,
     *     updated_at: ?string,
     *     actor: ?string
     * }
     */
    private function normalizeRun(array $run): array
    {
        $actor = null;
        if (isset($run['actor']) && \is_array($run['actor'])) {
            $actor = isset($run['actor']['login']) && \is_string($run['actor']['login'])
                ? $run['actor']['login']
                : null;
        }

        return [
            'id' => isset($run['id']) && is_numeric($run['id']) ? (int) $run['id'] : null,
            'name' => \is_string($run['name'] ?? null) ? $run['name'] : 'Unknown workflow',
            'display_title' => \is_string($run['display_title'] ?? null) ? $run['display_title'] : '',
            'status' => \is_string($run['status'] ?? null) ? $run['status'] : 'unknown',
            'conclusion' => \is_string($run['conclusion'] ?? null) ? $run['conclusion'] : null,
            'html_url' => \is_string($run['html_url'] ?? null) ? $run['html_url'] : '',
            'head_branch' => \is_string($run['head_branch'] ?? null) ? $run['head_branch'] : '',
            'event' => \is_string($run['event'] ?? null) ? $run['event'] : '',
            'created_at' => \is_string($run['created_at'] ?? null) ? $run['created_at'] : null,
            'updated_at' => \is_string($run['updated_at'] ?? null) ? $run['updated_at'] : null,
            'actor' => $actor,
        ];
    }
}
