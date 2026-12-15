<?php

use Siberfx\AiSearch\Content\ContentRegistry;
use Siberfx\AiSearch\Contracts\ContentProvider;
use Siberfx\AiSearch\DTO\ContentEntry;
use Siberfx\AiSearch\Sitemap\SitemapGenerator;
use Siberfx\AiSearch\Support\UrlValidator;

function sitemapFor(array $entries, int $maxUrls = 50000): SitemapGenerator
{
    $provider = new class($entries) implements ContentProvider
    {
        public function __construct(private array $entries) {}

        public function entries(): iterable
        {
            return $this->entries;
        }
    };

    $urls = new UrlValidator('https://example.com');
    $registry = (new ContentRegistry($urls))->register($provider);

    return new SitemapGenerator($registry, $urls, $maxUrls);
}

test('renders a valid urlset with escaped locations and lastmod only when known', function () {
    $xml = sitemapFor([
        new ContentEntry('a', 'https://example.com/a?x=1&y=2', 'A', modifiedAt: new DateTimeImmutable('2026-01-02T03:04:05+00:00')),
        new ContentEntry('b', 'https://example.com/b', 'B'),
    ])->render();

    $doc = new SimpleXMLElement($xml);

    expect($doc->getName())->toBe('urlset')
        ->and((string) $doc->url[0]->loc)->toBe('https://example.com/a?x=1&y=2')
        ->and((string) $doc->url[0]->lastmod)->toBe('2026-01-02T03:04:05+00:00')
        ->and(isset($doc->url[1]->lastmod))->toBeFalse()
        ->and($xml)->not->toContain('priority')
        ->and($xml)->not->toContain('changefreq');
});

test('large sites produce a sitemap index pointing at numbered pages', function () {
    $entries = array_map(fn ($i) => new ContentEntry("p{$i}", "https://example.com/p{$i}", "P{$i}"), range(1, 5));
    $generator = sitemapFor($entries, maxUrls: 2);

    $index = new SimpleXMLElement($generator->render());

    expect($index->getName())->toBe('sitemapindex')
        ->and(count($index->sitemap))->toBe(3)
        ->and((string) $index->sitemap[2]->loc)->toBe('https://example.com/sitemap.xml?page=3');

    $page3 = new SimpleXMLElement($generator->render(3));

    expect(count($page3->url))->toBe(1);
});

test('pages beyond the last one do not exist', function () {
    expect(sitemapFor([new ContentEntry('a', 'https://example.com/a', 'A')])->render(2))->toBeNull();
});
