<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Events;

/**
 * Dispatched after llms.txt or llms-full.txt was generated (cache miss only).
 */
final readonly class LlmResourcesGenerated
{
    public function __construct(
        public string $resource,
        public int $entries,
        public int $bytes,
    ) {}
}
