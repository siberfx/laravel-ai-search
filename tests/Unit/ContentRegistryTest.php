<?php

use Siberfx\AiSearch\Content\ContentRegistry;
use Siberfx\AiSearch\Contracts\ContentProvider;
use Siberfx\AiSearch\DTO\ContentEntry;
use Siberfx\AiSearch\Support\UrlValidator;
use Siberfx\AiSearch\Tests\Fixtures\ArrayContentProvider;

function registryWith(array $entries): ContentRegistry
{
    $provider = new class($entries) implements ContentProvider
    {
        public function __construct(private array $entries) {}

        public function entries(): iterable
        {
            return $this->entries;
        }
    };

    return (new ContentRegistry(new UrlValidator('https://example.com')))->register($provider);
}

test('only published, indexable, unrestricted entries are included', function () {
    ArrayContentProvider::reset();
    $registry = registryWith(ArrayContentProvider::defaults());

    $urls = array_map(fn (ContentEntry $e) => $e->url, iterator_to_array($registry->entries(), false));

    expect($urls)->toBe(['https://example.com/', 'https://example.com/docs/guide']);
});

test('audit explains every exclusion', function () {
    $registry = registryWith(ArrayContentProvider::defaults());

    expect($registry->audit())->toBe([
        'total' => 5,
        'included' => 2,
        'excluded' => ['not_published' => 1, 'noindex' => 1, 'restricted' => 1],
    ]);
});

test('duplicate canonical URLs are emitted once', function () {
    $registry = registryWith([
        new ContentEntry('a', 'https://example.com/x', 'First'),
        new ContentEntry('b', 'https://example.com/x/', 'Second'),
        new ContentEntry('c', 'https://example.com/x', 'Third'),
    ]);

    expect($registry->audit()['excluded'])->toBe(['duplicate_url' => 1]);
    expect($registry->audit()['included'])->toBe(2);
});

test('entries on another host are rejected even when marked public', function () {
    $registry = registryWith([new ContentEntry('evil', 'https://evil.test/page', 'Nope')]);

    expect($registry->audit()['excluded'])->toBe(['invalid_url' => 1]);
});

test('entries without a title are rejected', function () {
    $registry = registryWith([new ContentEntry('blank', 'https://example.com/b', '   ')]);

    expect($registry->audit()['excluded'])->toBe(['missing_title' => 1]);
});

test('entries stream lazily from the provider', function () {
    $provider = new class implements ContentProvider
    {
        public static int $pulled = 0;

        public function entries(): iterable
        {
            foreach (range(1, 1000) as $i) {
                self::$pulled++;

                yield new ContentEntry("p{$i}", "https://example.com/p{$i}", "Page {$i}");
            }
        }
    };

    $registry = (new ContentRegistry(new UrlValidator('https://example.com')))->register($provider);
    $first = $registry->entries()->current();

    expect($first->url)->toBe('https://example.com/p1')
        ->and($provider::$pulled)->toBe(1);
});
