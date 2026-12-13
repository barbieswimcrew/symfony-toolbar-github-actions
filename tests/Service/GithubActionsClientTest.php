<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Tests\Service;

use Barbieswimcrew\GithubActionsToolbar\Service\GithubActionsClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class GithubActionsClientTest extends TestCase
{
    public function testReturnsConfigurationErrorWhenRepositoryMissing(): void
    {
        $client = new GithubActionsClient(
            httpClient: new MockHttpClient(),
            repository: null,
            token: 'token',
        );

        $status = $client->fetchStatus();

        self::assertFalse($status['configured']);
        self::assertNotNull($status['error']);
        self::assertStringContainsString('Repository is not configured', (string) $status['error']);
    }

    public function testReturnsConfigurationErrorWhenTokenMissing(): void
    {
        $client = new GithubActionsClient(
            httpClient: new MockHttpClient(),
            repository: 'owner/repo',
            token: null,
        );

        $status = $client->fetchStatus();

        self::assertFalse($status['configured']);
        self::assertNotNull($status['error']);
        self::assertStringContainsString('token is missing', (string) $status['error']);
    }

    public function testReturnsErrorForInvalidRepositoryFormat(): void
    {
        $client = new GithubActionsClient(
            httpClient: new MockHttpClient(),
            repository: 'invalid',
            token: 'token',
        );

        $status = $client->fetchStatus();

        self::assertFalse($status['configured']);
        self::assertNotNull($status['error']);
        self::assertStringContainsString('Invalid repository format', (string) $status['error']);
    }

    public function testFetchesAndNormalizesWorkflowRuns(): void
    {
        $payload = [
            'workflow_runs' => [
                [
                    'id' => 11,
                    'name' => 'CI',
                    'display_title' => 'Fix toolbar',
                    'status' => 'in_progress',
                    'conclusion' => null,
                    'html_url' => 'https://github.com/owner/repo/actions/runs/11',
                    'head_branch' => 'feature',
                    'event' => 'push',
                    'created_at' => '2026-01-01T10:00:00Z',
                    'updated_at' => '2026-01-01T10:05:00Z',
                    'actor' => ['login' => 'octocat'],
                ],
                [
                    'id' => 10,
                    'name' => 'CI',
                    'display_title' => 'Previous',
                    'status' => 'completed',
                    'conclusion' => 'success',
                    'html_url' => 'https://github.com/owner/repo/actions/runs/10',
                    'head_branch' => 'main',
                    'event' => 'push',
                    'created_at' => '2026-01-01T09:00:00Z',
                    'updated_at' => '2026-01-01T09:10:00Z',
                    'actor' => ['login' => 'octocat'],
                ],
            ],
        ];

        $httpClient = new MockHttpClient(static function (string $method, string $url, array $options) use ($payload): MockResponse {
            self::assertSame('GET', $method);
            self::assertStringContainsString('https://api.github.com/repos/owner/repo/actions/runs', $url);

            $headers = $options['normalized_headers'] ?? [];
            $authorization = $headers['authorization'][0] ?? null;
            if ($authorization === null && isset($options['headers']) && \is_array($options['headers'])) {
                foreach ($options['headers'] as $header) {
                    if (\is_string($header) && str_starts_with($header, 'Authorization:')) {
                        $authorization = $header;
                        break;
                    }
                }
            }
            self::assertNotNull($authorization);
            self::assertStringContainsString('Bearer secret-token', (string) $authorization);

            return new MockResponse(json_encode($payload, \JSON_THROW_ON_ERROR), [
                'http_code' => 200,
                'response_headers' => ['content-type' => 'application/json'],
            ]);
        });

        $client = new GithubActionsClient(
            httpClient: $httpClient,
            repository: 'owner/repo',
            token: 'secret-token',
            cacheTtl: 0,
        );

        $status = $client->fetchStatus();

        self::assertTrue($status['configured']);
        self::assertNull($status['error']);
        self::assertCount(1, $status['active_runs']);
        self::assertSame('CI', $status['active_runs'][0]['name']);
        self::assertSame('in_progress', $status['active_runs'][0]['status']);
        self::assertSame('octocat', $status['active_runs'][0]['actor']);
        self::assertSame(11, $status['latest_run']['id'] ?? null);
        self::assertNotNull($status['fetched_at']);
    }

    public function testUsesCacheOnSubsequentCalls(): void
    {
        $calls = 0;
        $httpClient = new MockHttpClient(static function () use (&$calls): MockResponse {
            ++$calls;

            return new MockResponse(json_encode([
                'workflow_runs' => [
                    [
                        'id' => 1,
                        'name' => 'CI',
                        'status' => 'completed',
                        'conclusion' => 'success',
                        'html_url' => 'https://example.test',
                        'head_branch' => 'main',
                        'event' => 'push',
                        'actor' => ['login' => 'octocat'],
                    ],
                ],
            ], \JSON_THROW_ON_ERROR), [
                'http_code' => 200,
                'response_headers' => ['content-type' => 'application/json'],
            ]);
        });

        $client = new GithubActionsClient(
            httpClient: $httpClient,
            repository: 'owner/repo',
            token: 'token',
            cacheTtl: 60,
            cache: new ArrayAdapter(),
        );

        $first = $client->fetchStatus();
        $second = $client->fetchStatus();

        self::assertSame(1, $calls);
        self::assertSame($first['fetched_at'], $second['fetched_at']);
        self::assertSame('success', $second['latest_run']['conclusion'] ?? null);
    }

    public function testSurfacesHttpClientErrors(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('boom', ['http_code' => 500]),
        ]);

        $client = new GithubActionsClient(
            httpClient: $httpClient,
            repository: 'owner/repo',
            token: 'token',
            cacheTtl: 0,
        );

        $status = $client->fetchStatus();

        self::assertTrue($status['configured']);
        self::assertNotNull($status['error']);
        self::assertSame([], $status['active_runs']);
        self::assertNull($status['latest_run']);
    }
}
