<?php

declare(strict_types=1);

namespace Barbieswimcrew\GithubActionsToolbar\Tests\DependencyInjection;

use Barbieswimcrew\GithubActionsToolbar\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[]]);

        self::assertTrue($config['enabled']);
        self::assertNull($config['repository']);
        self::assertNull($config['token']);
        self::assertSame(30, $config['cache_ttl']);
        self::assertSame(15, $config['per_page']);
        self::assertSame(10, $config['poll_interval']);
    }

    public function testCustomConfiguration(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'enabled' => false,
            'repository' => 'owner/repo',
            'token' => 'secret',
            'cache_ttl' => 5,
            'per_page' => 20,
            'poll_interval' => 0,
        ]]);

        self::assertFalse($config['enabled']);
        self::assertSame('owner/repo', $config['repository']);
        self::assertSame('secret', $config['token']);
        self::assertSame(5, $config['cache_ttl']);
        self::assertSame(20, $config['per_page']);
        self::assertSame(0, $config['poll_interval']);
    }
}
