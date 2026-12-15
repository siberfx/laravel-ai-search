<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\Exceptions\InvalidConfigurationException;
use Siberfx\AiSearch\Http\Requests\SitemapRequest;

/**
 * Public, read-only endpoints. They never accept input beyond validated query parameters,
 * never expose configuration, and never include private content.
 */
final class PublicResourceController extends Controller
{
    public function __construct(private readonly AiSearchManager $manager) {}

    public function robots(): Response
    {
        try {
            $body = $this->manager->robots();
        } catch (InvalidConfigurationException $exception) {
            // Fail closed: a malformed policy must not be served as if it were valid.
            Log::warning('ai-search: robots.txt is misconfigured.', ['reason' => $exception->getMessage()]);

            return $this->text('robots.txt is temporarily unavailable.', 503);
        }

        return $this->text($body);
    }

    public function sitemap(SitemapRequest $request): Response
    {
        $body = $this->manager->sitemap($request->page());

        if ($body === null) {
            return $this->text('Not found.', 404);
        }

        return $this->text($body, 200, 'application/xml; charset=UTF-8');
    }

    public function llms(): Response
    {
        return $this->text($this->manager->llmsTxt());
    }

    public function llmsFull(): Response
    {
        return $this->text($this->manager->llmsFullTxt());
    }

    private function text(string $body, int $status = 200, string $type = 'text/plain; charset=UTF-8'): Response
    {
        $ttl = $status === 200 ? 300 : 0;

        return response($body, $status, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $ttl > 0 ? "public, max-age={$ttl}" : 'no-store',
        ]);
    }
}
