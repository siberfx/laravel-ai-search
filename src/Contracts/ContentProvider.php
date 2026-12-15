<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Contracts;

use Siberfx\AiSearch\DTO\ContentEntry;

/**
 * Supplies public content to the package.
 *
 * Implementations decide what is public. The registry still re-checks every
 * entry (published, indexable, not restricted, valid URL), so a provider that
 * forgets a flag cannot leak private content into llms.txt or the sitemap.
 *
 * Use lazy generators or chunked queries for large sites:
 *
 *     public function entries(): iterable
 *     {
 *         foreach (Post::published()->public()->lazyById(500) as $post) {
 *             yield new ContentEntry(...);
 *         }
 *     }
 */
interface ContentProvider
{
    /**
     * @return iterable<ContentEntry>
     */
    public function entries(): iterable;
}
