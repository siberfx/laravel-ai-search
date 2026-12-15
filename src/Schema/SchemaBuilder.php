<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Schema;

use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use InvalidArgumentException;
use JsonException;
use Siberfx\AiSearch\Support\UrlValidator;

/**
 * Composes Schema.org JSON-LD as a single @graph.
 *
 * Rules enforced here:
 *  - Only values the caller supplies are emitted; empty values are dropped,
 *    so nothing (ratings, prices, dates, credentials) is ever invented.
 *  - Nodes that share an @id are merged. Conflicting values are not overwritten;
 *    the first value wins and a warning is recorded.
 *  - Missing required properties produce warnings, not silent output.
 *  - JSON is encoded with HEX flags so "</script>" in data cannot break out of the tag.
 *
 * Valid structured data does not guarantee rich results or AI citations.
 * Only mark up content that is visible on the page.
 */
final class SchemaBuilder
{
    private const CONTEXT = 'https://schema.org';

    /** @var array<string, array<string, mixed>> keyed by @id */
    private array $nodes = [];

    /** @var list<string> */
    private array $warnings = [];

    /**
     * @param  array{name: ?string, url: ?string, language: ?string, organization: array{name: ?string, url: ?string, logo: ?string, same_as: list<string>}}  $site
     */
    public function __construct(
        private readonly UrlValidator $urls,
        private readonly array $site,
    ) {}

    /**
     * @param  array{name?: ?string, url?: ?string, logo?: ?string, email?: ?string, telephone?: ?string, sameAs?: list<string>, description?: ?string}  $data
     */
    public function organization(array $data = []): static
    {
        $data = array_merge([
            'name' => $this->site['organization']['name'] ?? null,
            'url' => $this->site['organization']['url'] ?? $this->site['url'] ?? null,
            'logo' => $this->site['organization']['logo'] ?? null,
            'sameAs' => $this->site['organization']['same_as'] ?? [],
        ], $data);

        return $this->add('Organization', $this->siteId('#organization'), [
            'name' => $this->text($data['name'] ?? null),
            'url' => $this->url($data['url'] ?? null),
            'logo' => $this->url($data['logo'] ?? null, sameHostOnly: false),
            'description' => $this->text($data['description'] ?? null),
            'email' => $this->text($data['email'] ?? null),
            'telephone' => $this->text($data['telephone'] ?? null),
            'sameAs' => $this->urlList($data['sameAs'] ?? []),
        ], required: ['name']);
    }

    /**
     * @param  array{name?: ?string, url?: ?string, description?: ?string, inLanguage?: ?string}  $data
     */
    public function website(array $data = []): static
    {
        return $this->add('WebSite', $this->siteId('#website'), [
            'name' => $this->text($data['name'] ?? $this->site['name'] ?? null),
            'url' => $this->url($data['url'] ?? $this->site['url'] ?? null),
            'description' => $this->text($data['description'] ?? null),
            'inLanguage' => $this->text($data['inLanguage'] ?? $this->site['language'] ?? null),
            'publisher' => ['@id' => $this->siteId('#organization')],
        ], required: ['name', 'url']);
    }

    /**
     * @param  array{name?: ?string, url?: ?string, description?: ?string, type?: string, datePublished?: DateTimeInterface|string|null, dateModified?: DateTimeInterface|string|null, inLanguage?: ?string, image?: ?string}  $data
     */
    public function webPage(array $data): static
    {
        $type = $data['type'] ?? 'WebPage';

        if (! in_array($type, ['WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'ItemPage'], true)) {
            throw new InvalidArgumentException("Unsupported WebPage subtype [{$type}].");
        }

        $url = $this->url($data['url'] ?? null);
        $id = $url !== null ? $url.'#webpage' : null;

        return $this->add($type, $id, [
            'name' => $this->text($data['name'] ?? null),
            'url' => $url,
            'description' => $this->text($data['description'] ?? null),
            'inLanguage' => $this->text($data['inLanguage'] ?? $this->site['language'] ?? null),
            'datePublished' => $this->date($data['datePublished'] ?? null),
            'dateModified' => $this->date($data['dateModified'] ?? null),
            'image' => $this->url($data['image'] ?? null, sameHostOnly: false),
            'isPartOf' => ['@id' => $this->siteId('#website')],
        ], required: ['name', 'url']);
    }

    /**
     * Article or BlogPosting. Author is only emitted when a name is supplied.
     *
     * @param  array{type?: 'Article'|'BlogPosting'|'NewsArticle', headline?: ?string, url?: ?string, description?: ?string, author?: ?string, authorUrl?: ?string, datePublished?: DateTimeInterface|string|null, dateModified?: DateTimeInterface|string|null, image?: ?string, inLanguage?: ?string}  $data
     */
    public function article(array $data): static
    {
        $type = $data['type'] ?? 'Article';

        if (! in_array($type, ['Article', 'BlogPosting', 'NewsArticle'], true)) {
            throw new InvalidArgumentException("Unsupported article type [{$type}].");
        }

        $url = $this->url($data['url'] ?? null);
        $author = $this->text($data['author'] ?? null);

        return $this->add($type, $url !== null ? $url.'#article' : null, [
            'headline' => $this->text($data['headline'] ?? null),
            'description' => $this->text($data['description'] ?? null),
            'url' => $url,
            'mainEntityOfPage' => $url !== null ? ['@id' => $url.'#webpage'] : null,
            'author' => $author !== null
                ? array_filter([
                    '@type' => 'Person',
                    'name' => $author,
                    'url' => $this->url($data['authorUrl'] ?? null),
                ])
                : null,
            'datePublished' => $this->date($data['datePublished'] ?? null),
            'dateModified' => $this->date($data['dateModified'] ?? null),
            'image' => $this->url($data['image'] ?? null, sameHostOnly: false),
            'inLanguage' => $this->text($data['inLanguage'] ?? $this->site['language'] ?? null),
            'publisher' => ['@id' => $this->siteId('#organization')],
        ], required: ['headline']);
    }

    /**
     * @param  list<array{name?: ?string, url?: ?string}>  $items  Ordered from the root to the current page.
     */
    public function breadcrumbs(array $items, ?string $pageUrl = null): static
    {
        $listItems = [];

        foreach (array_values($items) as $index => $item) {
            $name = $this->text($item['name'] ?? null);
            $url = $this->url($item['url'] ?? null);

            if ($name === null || $url === null) {
                $this->warnings[] = 'BreadcrumbList item '.($index + 1).' skipped: name and URL are required.';

                continue;
            }

            $listItems[] = [
                '@type' => 'ListItem',
                'position' => count($listItems) + 1,
                'name' => $name,
                'item' => $url,
            ];
        }

        if ($listItems === []) {
            return $this;
        }

        $id = $pageUrl !== null ? $this->url($pageUrl).'#breadcrumb' : null;

        return $this->add('BreadcrumbList', $id, ['itemListElement' => $listItems], required: []);
    }

    /**
     * Adds any other Schema.org type. Keys with null or empty values are removed.
     *
     * @param  array<string, mixed>  $properties
     * @param  list<string>  $required
     */
    public function add(string $type, ?string $id, array $properties, array $required = []): static
    {
        if (preg_match('/^[A-Za-z]+$/', $type) !== 1) {
            throw new InvalidArgumentException('Invalid Schema.org type name.');
        }

        $node = array_filter($properties, fn ($value) => $value !== null && $value !== '' && $value !== []);
        $node = ['@type' => $type] + ($id !== null ? ['@id' => $id] : []) + $node;

        foreach ($required as $property) {
            if (! isset($node[$property])) {
                $this->warnings[] = "{$type} is missing recommended property [{$property}]; node skipped.";

                return $this;
            }
        }

        $key = $id ?? $type.'#'.count($this->nodes);

        if (! isset($this->nodes[$key])) {
            $this->nodes[$key] = $node;

            return $this;
        }

        foreach ($node as $property => $value) {
            if (! array_key_exists($property, $this->nodes[$key])) {
                $this->nodes[$key][$property] = $value;
            } elseif ($this->nodes[$key][$property] !== $value) {
                $this->warnings[] = "Conflicting value for [{$property}] on {$key}; first value kept.";
            }
        }

        return $this;
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * @return array{'@context': string, '@graph': list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            '@context' => self::CONTEXT,
            '@graph' => array_values($this->nodes),
        ];
    }

    /**
     * @throws JsonException
     */
    public function toJson(): string
    {
        return json_encode(
            $this->toArray(),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }

    /**
     * Returns the <script type="application/ld+json"> block, or an empty string when there is nothing to output.
     */
    public function render(): string
    {
        if ($this->nodes === []) {
            return '';
        }

        return '<script type="application/ld+json">'.$this->toJson().'</script>';
    }

    private function siteId(string $fragment): ?string
    {
        $origin = $this->urls->siteOrigin();

        return $origin !== null ? $origin.'/'.ltrim($fragment, '/') : null;
    }

    private function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : $text;
    }

    private function url(mixed $value, bool $sameHostOnly = true): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = $this->urls->normalize((string) $value, $sameHostOnly);

        if ($normalized === null) {
            $this->warnings[] = 'Skipped a URL that is not an absolute http(s) URL'.($sameHostOnly ? ' on the site host.' : '.');
        }

        return $normalized;
    }

    /**
     * @param  list<string>  $urls
     * @return list<string>
     */
    private function urlList(array $urls): array
    {
        return array_values(array_filter(
            array_map(fn ($url) => $this->url($url, sameHostOnly: false), $urls),
        ));
    }

    private function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)->format(DATE_ATOM);
        }

        try {
            return (new DateTimeImmutable((string) $value))->format(DATE_ATOM);
        } catch (Exception) {
            $this->warnings[] = 'Skipped an invalid date value.';

            return null;
        }
    }
}
