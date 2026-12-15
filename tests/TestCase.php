<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Siberfx\AiSearch\AiSearchServiceProvider;
use Siberfx\AiSearch\Tests\Fixtures\ArrayContentProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [AiSearchServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('ai-search', $this->aiSearchConfig());
    }

    /**
     * Every feature on by default for tests. Override in subclasses to change it.
     *
     * @return array<string, mixed>
     */
    protected function aiSearchConfig(): array
    {
        $config = require dirname(__DIR__).'/config/ai-search.php';

        return array_replace_recursive($config, [
            'enabled' => true,
            'site' => [
                'name' => 'Example',
                'url' => 'https://example.com',
                'description' => 'An example site for tests.',
                'language' => 'en',
            ],
            'robots' => [
                'enabled' => true,
                'groups' => [
                    ['user_agent' => '*', 'disallow' => ['/admin']],
                ],
                'sitemaps' => [],
            ],
            'sitemap' => ['enabled' => true, 'max_urls' => 50000, 'cache_ttl' => 3600],
            'llms' => ['enabled' => true, 'full_enabled' => true, 'cache_ttl' => 3600],
            'content' => ['providers' => [ArrayContentProvider::class]],
            'cache' => ['store' => 'array', 'prefix' => 'ai-search'],
        ]);
    }
}
