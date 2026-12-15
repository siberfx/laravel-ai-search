<?php

declare(strict_types=1);

namespace Siberfx\AiSearch;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Events\Dispatcher;
use Siberfx\AiSearch\Content\ContentRegistry;
use Siberfx\AiSearch\Events\LlmResourcesGenerated;
use Siberfx\AiSearch\Events\SitemapGenerated;
use Siberfx\AiSearch\Llm\LlmFullTxtGenerator;
use Siberfx\AiSearch\Llm\LlmTxtGenerator;
use Siberfx\AiSearch\Metadata\MetadataBuilder;
use Siberfx\AiSearch\Robots\RobotsRenderer;
use Siberfx\AiSearch\Schema\SchemaBuilder;
use Siberfx\AiSearch\Sitemap\SitemapGenerator;
use Siberfx\AiSearch\Support\ResourceCache;
use Siberfx\AiSearch\Support\UrlValidator;

/**
 * Entry point for the package. Resolved from the container and exposed through the facade.
 *
 * It receives its configuration as an array, so tests and applications can
 * build it without touching global state.
 */
final class AiSearchManager
{
    private ?ContentRegistry $registry = null;

    private ?UrlValidator $urls = null;

    private ?ResourceCache $cache = null;

    /**
     * @param  array<string, mixed>  $config  The `ai-search` configuration array.
     */
    public function __construct(
        private readonly array $config,
        private readonly CacheFactory $cacheFactory,
        private readonly Dispatcher $events,
    ) {}

    public function enabled(string $feature): bool
    {
        if (! ($this->config['enabled'] ?? false)) {
            return false;
        }

        return match ($feature) {
            'robots' => (bool) data_get($this->config, 'robots.enabled'),
            'sitemap' => (bool) data_get($this->config, 'sitemap.enabled'),
            'llms' => (bool) data_get($this->config, 'llms.enabled'),
            'llms_full' => (bool) data_get($this->config, 'llms.enabled') && (bool) data_get($this->config, 'llms.full_enabled'),
            default => false,
        };
    }

    public function urls(): UrlValidator
    {
        return $this->urls ??= new UrlValidator((string) data_get($this->config, 'site.url', ''));
    }

    public function content(): ContentRegistry
    {
        return $this->registry ??= new ContentRegistry($this->urls());
    }

    public function metadata(): MetadataBuilder
    {
        return new MetadataBuilder($this->urls(), [
            'title_suffix' => data_get($this->config, 'metadata.title_suffix'),
            'title_max_length' => (int) data_get($this->config, 'metadata.title_max_length', 60),
            'description_max_length' => (int) data_get($this->config, 'metadata.description_max_length', 160),
            'site_name' => data_get($this->config, 'site.name'),
            'language' => data_get($this->config, 'site.language'),
        ]);
    }

    public function schema(): SchemaBuilder
    {
        return new SchemaBuilder($this->urls(), [
            'name' => data_get($this->config, 'site.name'),
            'url' => data_get($this->config, 'site.url'),
            'language' => data_get($this->config, 'site.language'),
            'organization' => [
                'name' => data_get($this->config, 'site.organization.name'),
                'url' => data_get($this->config, 'site.organization.url'),
                'logo' => data_get($this->config, 'site.organization.logo'),
                'same_as' => (array) data_get($this->config, 'site.organization.same_as', []),
            ],
        ]);
    }

    /**
     * Generated robots.txt. Throws InvalidConfigurationException when the policy is malformed.
     */
    public function robots(): string
    {
        $sitemap = $this->enabled('sitemap')
            ? $this->urls()->siteUrlFor((string) data_get($this->config, 'sitemap.path', 'sitemap.xml'))
            : null;

        return (new RobotsRenderer(
            $this->urls(),
            (array) data_get($this->config, 'robots.groups', []),
            (array) data_get($this->config, 'robots.sitemaps', []),
            $sitemap,
        ))->render();
    }

    /**
     * Sitemap index or page. Returns null when $page does not exist.
     */
    public function sitemap(?int $page = null): ?string
    {
        $key = 'sitemap:'.($page ?? 'index');
        $ttl = (int) data_get($this->config, 'sitemap.cache_ttl', 3600);

        $body = $this->cache()->remember($key, $ttl, function () use ($page) {
            $xml = $this->sitemapGenerator()->render($page);

            if ($xml !== null) {
                $this->events->dispatch(new SitemapGenerated($page, strlen($xml)));
            }

            return $xml ?? '';
        });

        return $body === '' ? null : $body;
    }

    public function llmsTxt(): string
    {
        return $this->cache()->remember('llms', (int) data_get($this->config, 'llms.cache_ttl', 3600), function () {
            $registry = $this->content();

            $body = (new LlmTxtGenerator(
                $registry,
                $this->siteSummary(),
                (int) data_get($this->config, 'llms.max_entries', 500),
            ))->render();

            $this->events->dispatch(new LlmResourcesGenerated('llms.txt', $registry->audit()['included'], strlen($body)));

            return $body;
        });
    }

    public function llmsFullTxt(): string
    {
        return $this->cache()->remember('llms-full', (int) data_get($this->config, 'llms.cache_ttl', 3600), function () {
            $body = (new LlmFullTxtGenerator(
                $this->content(),
                $this->siteSummary(),
                (int) data_get($this->config, 'llms.full_max_chars', 500000),
                (int) data_get($this->config, 'llms.full_entry_max_chars', 20000),
            ))->render();

            $this->events->dispatch(new LlmResourcesGenerated('llms-full.txt', $this->content()->audit()['included'], strlen($body)));

            return $body;
        });
    }

    /**
     * Invalidates every cached resource. Call after publishing, editing or
     * unpublishing content, or let your app call it from model observers.
     */
    public function flushCache(): void
    {
        $this->cache()->invalidate();
    }

    /**
     * @return array{name: ?string, description: ?string, language: ?string, url: ?string}
     */
    private function siteSummary(): array
    {
        return [
            'name' => data_get($this->config, 'site.name'),
            'description' => data_get($this->config, 'site.description'),
            'language' => data_get($this->config, 'site.language'),
            'url' => data_get($this->config, 'site.url'),
        ];
    }

    private function sitemapGenerator(): SitemapGenerator
    {
        return new SitemapGenerator(
            $this->content(),
            $this->urls(),
            (int) data_get($this->config, 'sitemap.max_urls', 50000),
            (string) data_get($this->config, 'sitemap.path', 'sitemap.xml'),
        );
    }

    private function cache(): ResourceCache
    {
        return $this->cache ??= new ResourceCache(
            $this->cacheFactory,
            data_get($this->config, 'cache.store'),
            (string) data_get($this->config, 'cache.prefix', 'ai-search'),
        );
    }
}
