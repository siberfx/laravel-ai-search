<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Support;

/**
 * Validates and normalises absolute URLs before the package emits them.
 *
 * Accepted: absolute http(s) URLs without credentials or control/whitespace characters.
 * Fragments are removed because they are never sent to servers and must not
 * create duplicate canonical URLs.
 *
 * When $sameHostOnly is true the origin (scheme, host, port) must equal the
 * configured site origin. This is the guard that keeps generated resources
 * pointing at the site the administrator actually owns.
 */
final class UrlValidator
{
    public function __construct(private readonly string $siteUrl) {}

    public function siteOrigin(): ?string
    {
        $parts = parse_url($this->siteUrl);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $this->origin($parts);
    }

    public function isValidSiteUrl(): bool
    {
        return $this->siteOrigin() !== null
            && in_array(strtolower((string) parse_url($this->siteUrl, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    public function isHttps(): bool
    {
        return strtolower((string) parse_url($this->siteUrl, PHP_URL_SCHEME)) === 'https';
    }

    /**
     * Returns the normalised absolute URL, or null when the value is not acceptable.
     */
    public function normalize(?string $url, bool $sameHostOnly = true): ?string
    {
        if ($url === null) {
            return null;
        }

        // Check for control characters before trimming: trim() would silently remove NUL bytes.
        if (preg_match('/[\s\x00-\x1F\x7F]/', $url) === 1) {
            return null;
        }

        $url = trim($url);

        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if ($sameHostOnly) {
            $siteOrigin = $this->siteOrigin();

            if ($siteOrigin === null || $this->origin($parts) !== $siteOrigin) {
                return null;
            }
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $this->origin($parts).$path.$query;
    }

    /**
     * Absolute URL for a path on the configured site, e.g. "sitemap.xml" => "https://example.com/sitemap.xml".
     */
    public function siteUrlFor(string $path = ''): ?string
    {
        $origin = $this->siteOrigin();

        if ($origin === null) {
            return null;
        }

        return $origin.'/'.ltrim($path, '/');
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function origin(array $parts): string
    {
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return "{$scheme}://{$host}{$port}";
    }
}
