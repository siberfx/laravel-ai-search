<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Support;

use Closure;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;

/**
 * Caches generated resources (sitemap, llms.txt, llms-full.txt).
 *
 * Invalidation uses a version number stored in the cache: bumping it makes
 * every previously generated key unreachable, which works with any cache
 * driver (tags are not required).
 */
final class ResourceCache
{
    private const VERSION_KEY = 'version';

    public function __construct(
        private readonly CacheFactory $cache,
        private readonly ?string $store,
        private readonly string $prefix,
    ) {}

    /**
     * A TTL of zero or less disables caching for that resource.
     */
    public function remember(string $name, int $ttl, Closure $generate): string
    {
        if ($ttl <= 0) {
            return (string) $generate();
        }

        return (string) $this->repository()->remember($this->key($name), $ttl, fn () => (string) $generate());
    }

    public function invalidate(): void
    {
        $repository = $this->repository();
        $repository->forever($this->versionKey(), ((int) $repository->get($this->versionKey(), 0)) + 1);
    }

    private function key(string $name): string
    {
        $version = (int) $this->repository()->get($this->versionKey(), 0);

        return "{$this->prefix}:v{$version}:{$name}";
    }

    private function versionKey(): string
    {
        return "{$this->prefix}:".self::VERSION_KEY;
    }

    private function repository(): Repository
    {
        return $this->cache->store($this->store);
    }
}
