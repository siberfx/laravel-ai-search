<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Metadata;

use InvalidArgumentException;
use Siberfx\AiSearch\Support\UrlValidator;

/**
 * Builds the <head> metadata tags for one page: title, description, canonical,
 * robots, Open Graph, Twitter cards and hreflang alternates.
 *
 * Every value is escaped. Invalid URLs and conflicting canonical URLs throw,
 * so mistakes are visible in development instead of silently shipped.
 *
 * Use only()/except() when the host layout already renders some tags, to avoid duplicates.
 * Length limits are editorial hints (see warnings()) and never change output.
 */
final class MetadataBuilder
{
    private ?string $title = null;

    private ?string $description = null;

    private ?string $canonical = null;

    private ?string $robots = null;

    private ?string $image = null;

    private string $ogType = 'website';

    private ?string $locale = null;

    /** @var array<string, string> language => absolute URL */
    private array $alternates = [];

    private bool $suppressed = false;

    /** @var list<string>|null */
    private ?array $only = null;

    /** @var list<string> */
    private array $except = [];

    /**
     * @param  array{title_suffix: ?string, title_max_length: int, description_max_length: int, site_name: ?string, language: ?string}  $settings
     */
    public function __construct(
        private readonly UrlValidator $urls,
        private readonly array $settings,
    ) {
        $this->locale = $settings['language'] ?? null;
    }

    public function title(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description === null ? null : trim((string) preg_replace('/\s+/u', ' ', $description));

        return $this;
    }

    /**
     * @throws InvalidArgumentException when the URL is invalid or conflicts with an earlier canonical.
     */
    public function canonical(string $url): static
    {
        $normalized = $this->urls->normalize($url);

        if ($normalized === null) {
            throw new InvalidArgumentException('Canonical URL must be an absolute http(s) URL on the configured site.');
        }

        if ($this->canonical !== null && $this->canonical !== $normalized) {
            throw new InvalidArgumentException("Conflicting canonical URLs: [{$this->canonical}] and [{$normalized}].");
        }

        $this->canonical = $normalized;

        return $this;
    }

    public function robots(string $directive): static
    {
        if (preg_match('/^[a-z-]+(,\s*[a-z-]+)*$/i', $directive) !== 1) {
            throw new InvalidArgumentException('Invalid robots directive.');
        }

        $this->robots = strtolower(str_replace(' ', '', $directive));

        return $this;
    }

    /**
     * Marks the page as not indexable: emits "noindex,nofollow".
     */
    public function noindex(): static
    {
        return $this->robots('noindex,nofollow');
    }

    /**
     * Stops all output. Use for pages that should never be indexed when the
     * host layout must not render any metadata at all.
     */
    public function suppress(): static
    {
        $this->suppressed = true;

        return $this;
    }

    public function image(?string $url): static
    {
        if ($url === null) {
            $this->image = null;

            return $this;
        }

        $normalized = $this->urls->normalize($url, sameHostOnly: false);

        if ($normalized === null) {
            throw new InvalidArgumentException('Image URL must be an absolute http(s) URL.');
        }

        $this->image = $normalized;

        return $this;
    }

    /**
     * Open Graph type, e.g. "website", "article" or "product".
     */
    public function type(string $type): static
    {
        if (preg_match('/^[a-z.]+$/', $type) !== 1) {
            throw new InvalidArgumentException('Invalid Open Graph type.');
        }

        $this->ogType = $type;

        return $this;
    }

    public function locale(string $locale): static
    {
        if (preg_match('/^[a-zA-Z]{2,3}([-_][a-zA-Z0-9]{2,8})*$/', $locale) !== 1) {
            throw new InvalidArgumentException('Invalid locale.');
        }

        $this->locale = str_replace('-', '_', $locale);

        return $this;
    }

    public function alternate(string $language, string $url): static
    {
        $normalized = $this->urls->normalize($url);

        if ($normalized === null || preg_match('/^[a-zA-Z]{2,3}(-[a-zA-Z0-9]{2,8})*$/', $language) !== 1) {
            throw new InvalidArgumentException('Alternate language requires a valid language tag and a URL on the site.');
        }

        $this->alternates[$language] = $normalized;

        return $this;
    }

    /**
     * Render only the named groups: title, description, canonical, robots,
     * open_graph, twitter, alternates.
     *
     * @param  list<string>  $groups
     */
    public function only(array $groups): static
    {
        $this->only = $groups;

        return $this;
    }

    /**
     * @param  list<string>  $groups
     */
    public function except(array $groups): static
    {
        $this->except = $groups;

        return $this;
    }

    /**
     * Editorial hints. Never used to change output.
     *
     * @return list<string>
     */
    public function warnings(): array
    {
        $warnings = [];
        $title = $this->fullTitle();

        if ($title !== null && mb_strlen($title) > $this->settings['title_max_length']) {
            $warnings[] = 'Title is longer than '.$this->settings['title_max_length'].' characters.';
        }

        if ($this->description !== null && mb_strlen($this->description) > $this->settings['description_max_length']) {
            $warnings[] = 'Description is longer than '.$this->settings['description_max_length'].' characters.';
        }

        return $warnings;
    }

    public function render(): string
    {
        if ($this->suppressed) {
            return '';
        }

        $tags = [];

        if ($this->enabled('title') && ($title = $this->fullTitle()) !== null) {
            $tags[] = '<title>'.$this->e($title).'</title>';
        }

        if ($this->enabled('description') && $this->description !== null && $this->description !== '') {
            $tags[] = $this->meta('name', 'description', $this->description);
        }

        if ($this->enabled('canonical') && $this->canonical !== null) {
            $tags[] = '<link rel="canonical" href="'.$this->e($this->canonical).'">';
        }

        if ($this->enabled('robots') && $this->robots !== null) {
            $tags[] = $this->meta('name', 'robots', $this->robots);
        }

        if ($this->enabled('open_graph')) {
            $tags = array_merge($tags, $this->openGraph());
        }

        if ($this->enabled('twitter')) {
            $tags = array_merge($tags, $this->twitter());
        }

        if ($this->enabled('alternates')) {
            foreach ($this->alternates as $language => $url) {
                $tags[] = '<link rel="alternate" hreflang="'.$this->e($language).'" href="'.$this->e($url).'">';
            }
        }

        return implode("\n", $tags);
    }

    /** @return list<string> */
    private function openGraph(): array
    {
        $tags = [];

        if ($this->title !== null) {
            $tags[] = $this->meta('property', 'og:title', $this->title);
        }

        if ($this->description !== null && $this->description !== '') {
            $tags[] = $this->meta('property', 'og:description', $this->description);
        }

        if ($this->canonical !== null) {
            $tags[] = $this->meta('property', 'og:url', $this->canonical);
        }

        $tags[] = $this->meta('property', 'og:type', $this->ogType);

        if ($this->settings['site_name'] ?? null) {
            $tags[] = $this->meta('property', 'og:site_name', (string) $this->settings['site_name']);
        }

        if ($this->locale !== null) {
            $tags[] = $this->meta('property', 'og:locale', $this->locale);
        }

        if ($this->image !== null) {
            $tags[] = $this->meta('property', 'og:image', $this->image);
        }

        return $tags;
    }

    /** @return list<string> */
    private function twitter(): array
    {
        $tags = [
            $this->meta('name', 'twitter:card', $this->image !== null ? 'summary_large_image' : 'summary'),
        ];

        if ($this->title !== null) {
            $tags[] = $this->meta('name', 'twitter:title', $this->title);
        }

        if ($this->description !== null && $this->description !== '') {
            $tags[] = $this->meta('name', 'twitter:description', $this->description);
        }

        if ($this->image !== null) {
            $tags[] = $this->meta('name', 'twitter:image', $this->image);
        }

        return $tags;
    }

    private function fullTitle(): ?string
    {
        if ($this->title === null || $this->title === '') {
            return null;
        }

        $suffix = $this->settings['title_suffix'] ?? null;

        if ($suffix === null || $suffix === '' || str_ends_with($this->title, $suffix)) {
            return $this->title;
        }

        return $this->title.$suffix;
    }

    private function enabled(string $group): bool
    {
        if (in_array($group, $this->except, true)) {
            return false;
        }

        return $this->only === null || in_array($group, $this->only, true);
    }

    private function meta(string $attribute, string $name, string $content): string
    {
        return '<meta '.$attribute.'="'.$this->e($name).'" content="'.$this->e($content).'">';
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
