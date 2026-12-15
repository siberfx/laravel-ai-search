<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Content;

use Generator;
use Siberfx\AiSearch\Contracts\ContentProvider;
use Siberfx\AiSearch\DTO\ContentEntry;
use Siberfx\AiSearch\Support\UrlValidator;

/**
 * Collects public content from registered providers and applies the safety gate.
 *
 * An entry is included only when it is published, indexable, not restricted,
 * has a title, and has a canonical URL on the configured site. The first entry
 * for a URL wins, so duplicate canonical URLs are never emitted twice.
 */
final class ContentRegistry
{
    /** @var list<ContentProvider> */
    private array $providers = [];

    public function __construct(private readonly UrlValidator $urls) {}

    public function register(ContentProvider $provider): static
    {
        $this->providers[] = $provider;

        return $this;
    }

    public function providerCount(): int
    {
        return count($this->providers);
    }

    /**
     * Streams the entries that pass the safety gate, with URLs normalised.
     *
     * @return Generator<int, ContentEntry>
     */
    public function entries(): Generator
    {
        foreach ($this->walk() as [$entry, $reason]) {
            if ($reason === null) {
                yield $entry;
            }
        }
    }

    /**
     * Counts what was included and why other entries were excluded.
     *
     * @return array{total: int, included: int, excluded: array<string, int>}
     */
    public function audit(): array
    {
        $total = 0;
        $included = 0;
        $excluded = [];

        foreach ($this->walk() as [$entry, $reason]) {
            $total++;

            if ($reason === null) {
                $included++;

                continue;
            }

            $excluded[$reason] = ($excluded[$reason] ?? 0) + 1;
        }

        return ['total' => $total, 'included' => $included, 'excluded' => $excluded];
    }

    /**
     * Yields [normalised entry, null] for included entries and [entry, reason] for rejected ones.
     *
     * @return Generator<int, array{0: ContentEntry, 1: ?string}>
     */
    private function walk(): Generator
    {
        $seen = [];

        foreach ($this->providers as $provider) {
            foreach ($provider->entries() as $entry) {
                $reason = $this->rejectionReason($entry);

                if ($reason !== null) {
                    yield [$entry, $reason];

                    continue;
                }

                $url = $this->urls->normalize($entry->url);

                if (isset($seen[$url])) {
                    yield [$entry, 'duplicate_url'];

                    continue;
                }

                $seen[$url] = true;

                yield [new ContentEntry(
                    id: $entry->id,
                    url: $url,
                    title: trim($entry->title),
                    description: $entry->description,
                    body: $entry->body,
                    type: trim($entry->type) !== '' ? trim($entry->type) : 'Pages',
                    language: $entry->language,
                    publishedAt: $entry->publishedAt,
                    modifiedAt: $entry->modifiedAt,
                ), null];
            }
        }
    }

    private function rejectionReason(ContentEntry $entry): ?string
    {
        if (! $entry->published) {
            return 'not_published';
        }

        if (! $entry->indexable) {
            return 'noindex';
        }

        if ($entry->restricted) {
            return 'restricted';
        }

        if (trim($entry->title) === '') {
            return 'missing_title';
        }

        if ($this->urls->normalize($entry->url) === null) {
            return 'invalid_url';
        }

        return null;
    }
}
