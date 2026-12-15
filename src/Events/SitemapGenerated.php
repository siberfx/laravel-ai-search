<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Events;

/**
 * Dispatched after a sitemap document was generated (cache miss only).
 */
final readonly class SitemapGenerated
{
    public function __construct(
        public ?int $page,
        public int $bytes,
    ) {}
}
