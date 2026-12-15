<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Sitemap;

use DateTimeInterface;
use Siberfx\AiSearch\Content\ContentRegistry;
use Siberfx\AiSearch\Support\UrlValidator;
use XMLWriter;

/**
 * Builds sitemaps.org XML from the content registry.
 *
 * Only canonical, public, indexable entries reach this class (the registry
 * enforces that). Large sites are split: when the URL count exceeds $maxUrls,
 * the index document lists ?page=N files, each holding at most $maxUrls URLs.
 *
 * <lastmod> is emitted only from dates the provider supplied. priority and
 * changefreq are intentionally not emitted.
 */
final class SitemapGenerator
{
    private const NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public function __construct(
        private readonly ContentRegistry $registry,
        private readonly UrlValidator $urls,
        private readonly int $maxUrls,
        private readonly string $pagePath = 'sitemap.xml',
    ) {}

    /**
     * Returns the page XML, the sitemap index, or null when the page does not exist.
     */
    public function render(?int $page = null): ?string
    {
        $entries = $this->collect();
        $total = count($entries);

        if ($page === null) {
            return $total <= $this->maxUrls
                ? $this->urlset($entries)
                : $this->index($total);
        }

        $pages = max(1, (int) ceil($total / $this->maxUrls));

        if ($page < 1 || $page > $pages) {
            return null;
        }

        return $this->urlset(array_slice($entries, ($page - 1) * $this->maxUrls, $this->maxUrls));
    }

    /**
     * @return list<array{loc: string, lastmod: ?string}>
     */
    private function collect(): array
    {
        $entries = [];

        foreach ($this->registry->entries() as $entry) {
            $entries[] = [
                'loc' => $entry->url,
                'lastmod' => $this->date($entry->modifiedAt ?? $entry->publishedAt),
            ];
        }

        return $entries;
    }

    /**
     * @param  list<array{loc: string, lastmod: ?string}>  $entries
     */
    private function urlset(array $entries): string
    {
        $writer = $this->writer();
        $writer->startElementNs(null, 'urlset', self::NAMESPACE);

        foreach ($entries as $entry) {
            $writer->startElement('url');
            $writer->writeElement('loc', $entry['loc']);

            if ($entry['lastmod'] !== null) {
                $writer->writeElement('lastmod', $entry['lastmod']);
            }

            $writer->endElement();
        }

        $writer->endElement();

        return $this->finish($writer);
    }

    private function index(int $total): string
    {
        $pages = (int) ceil($total / $this->maxUrls);
        $base = $this->urls->siteUrlFor($this->pagePath) ?? $this->pagePath;

        $writer = $this->writer();
        $writer->startElementNs(null, 'sitemapindex', self::NAMESPACE);

        for ($page = 1; $page <= $pages; $page++) {
            $writer->startElement('sitemap');
            $writer->writeElement('loc', $base.'?page='.$page);
            $writer->endElement();
        }

        $writer->endElement();

        return $this->finish($writer);
    }

    private function writer(): XMLWriter
    {
        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->setIndent(false);
        $writer->startDocument('1.0', 'UTF-8');

        return $writer;
    }

    private function finish(XMLWriter $writer): string
    {
        $writer->endDocument();

        return $writer->outputMemory();
    }

    private function date(?DateTimeInterface $date): ?string
    {
        return $date?->format(DATE_ATOM);
    }
}
