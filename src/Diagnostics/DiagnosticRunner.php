<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Diagnostics;

use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\DTO\DiagnosticResult;
use Siberfx\AiSearch\Exceptions\InvalidConfigurationException;

/**
 * Runs local, deterministic checks. No check makes network requests, so the
 * diagnostics cannot be used for SSRF and do not depend on third-party services.
 *
 * A passing result means the configuration is consistent. It does not mean the
 * site is "AI optimized", indexed, or cited.
 */
final class DiagnosticRunner
{
    public function __construct(private readonly AiSearchManager $manager) {}

    /**
     * @return list<DiagnosticResult>
     */
    public function run(): array
    {
        return [
            $this->siteUrl(),
            $this->siteHttps(),
            $this->providers(),
            $this->contentAudit(),
            $this->robots(),
        ];
    }

    private function siteUrl(): DiagnosticResult
    {
        if ($this->manager->urls()->isValidSiteUrl()) {
            return new DiagnosticResult('site.url_valid', DiagnosticResult::PASS, 'info', 'Site URL is a valid absolute http(s) URL.');
        }

        return new DiagnosticResult(
            'site.url_valid', DiagnosticResult::FAIL, 'high',
            'Site URL is missing or is not an absolute http(s) URL.',
            remediation: 'Set AI_SEARCH_SITE_URL (or APP_URL) to an absolute URL such as https://example.com.',
        );
    }

    private function siteHttps(): DiagnosticResult
    {
        if (! $this->manager->urls()->isValidSiteUrl()) {
            return new DiagnosticResult('site.https', DiagnosticResult::SKIPPED, 'info', 'Skipped because the site URL is invalid.');
        }

        if ($this->manager->urls()->isHttps()) {
            return new DiagnosticResult('site.https', DiagnosticResult::PASS, 'info', 'Site URL uses HTTPS.');
        }

        return new DiagnosticResult(
            'site.https', DiagnosticResult::WARNING, 'medium',
            'Site URL does not use HTTPS.',
            remediation: 'Serve the site over HTTPS and update AI_SEARCH_SITE_URL. Local development may ignore this warning.',
        );
    }

    private function providers(): DiagnosticResult
    {
        $count = $this->manager->content()->providerCount();
        $needsContent = $this->manager->enabled('sitemap') || $this->manager->enabled('llms');

        if ($count === 0 && $needsContent) {
            return new DiagnosticResult(
                'content.providers', DiagnosticResult::WARNING, 'medium',
                'Sitemap or llms.txt is enabled but no content provider is registered.',
                evidence: ['providers' => 0],
                remediation: 'Register a class implementing ContentProvider in config/ai-search.php under content.providers.',
            );
        }

        return new DiagnosticResult('content.providers', DiagnosticResult::PASS, 'info', "{$count} content provider(s) registered.", ['providers' => $count]);
    }

    private function contentAudit(): DiagnosticResult
    {
        if ($this->manager->content()->providerCount() === 0) {
            return new DiagnosticResult('content.public_entries', DiagnosticResult::SKIPPED, 'info', 'No providers registered.');
        }

        $audit = $this->manager->content()->audit();

        if ($audit['included'] === 0) {
            return new DiagnosticResult(
                'content.public_entries', DiagnosticResult::WARNING, 'medium',
                'No content passes the public, published, indexable gate.',
                evidence: $audit,
                remediation: 'Check the exclusion counts in evidence; providers may be marking entries as unpublished, noindex or restricted.',
            );
        }

        return new DiagnosticResult(
            'content.public_entries', DiagnosticResult::PASS, 'info',
            "{$audit['included']} of {$audit['total']} entries are public and eligible.",
            evidence: $audit,
        );
    }

    private function robots(): DiagnosticResult
    {
        if (! $this->manager->enabled('robots')) {
            return new DiagnosticResult('robots.policy', DiagnosticResult::SKIPPED, 'info', 'robots.txt generation is disabled.');
        }

        try {
            $this->manager->robots();
        } catch (InvalidConfigurationException $exception) {
            return new DiagnosticResult(
                'robots.policy', DiagnosticResult::FAIL, 'high',
                'robots.txt policy is invalid and the endpoint returns 503.',
                evidence: ['reason' => $exception->getMessage()],
                remediation: 'Fix the robots.groups and robots.sitemaps entries in config/ai-search.php.',
            );
        }

        return new DiagnosticResult('robots.policy', DiagnosticResult::PASS, 'info', 'robots.txt policy is valid.');
    }
}
