<?php

/*
|--------------------------------------------------------------------------
| AI Search configuration
|--------------------------------------------------------------------------
|
| Every feature is opt-in. Nothing in this package changes your public
| behaviour until you enable the matching flag below.
|
| Important: enabling a feature does not guarantee that search engines or
| AI platforms will crawl, index, cite or recommend your site. See the
| README ("What this package cannot do") before you rely on it.
|
*/

return [

    /*
    | Master switch. When false, the package registers no public routes and
    | the facade returns empty output.
    */
    'enabled' => env('AI_SEARCH_ENABLED', true),

    'site' => [
        'name' => env('AI_SEARCH_SITE_NAME', env('APP_NAME', 'Laravel')),

        // Absolute https URL of the public site. Used to validate every URL
        // the package emits and to decide which hosts are "ours".
        'url' => env('AI_SEARCH_SITE_URL', env('APP_URL', 'http://localhost')),

        'description' => env('AI_SEARCH_SITE_DESCRIPTION'),

        // BCP 47 language tag, e.g. "en", "tr", "en-GB".
        'language' => env('AI_SEARCH_LANGUAGE', 'en'),

        'organization' => [
            // Only publish real, verifiable organisation facts. Empty values are dropped.
            'name' => env('AI_SEARCH_ORGANIZATION_NAME'),
            'url' => env('AI_SEARCH_ORGANIZATION_URL'),
            'logo' => env('AI_SEARCH_ORGANIZATION_LOGO'),
            'same_as' => [],
        ],
    ],

    /*
    | Metadata helpers. Lengths are editorial hints only, never ranking rules.
    */
    'metadata' => [
        'title_suffix' => null,
        'title_max_length' => 60,
        'description_max_length' => 160,
    ],

    /*
    | Content providers are classes implementing
    | Siberfx\AiSearch\Contracts\ContentProvider. They are resolved from the
    | container, so constructor dependencies are injected.
    */
    'content' => [
        'providers' => [],
    ],

    /*
    | robots.txt is a crawler REQUEST policy. It is not access control and it
    | does not remove content that has already been indexed.
    |
    | This package never replaces a robots.txt file that already exists in
    | public/. The route below only answers when the web server does not
    | serve a static file first.
    |
    | Crawler categories, for reference when you write your policy:
    |   - search:    crawlers that build search indexes (e.g. Googlebot, Bingbot).
    |   - training:  crawlers that collect data for model training (e.g. GPTBot, ClaudeBot).
    |   - retrieval: crawlers that fetch pages to answer a user's AI search query.
    |   - user:      fetchers triggered directly by a user action.
    | Allowing a retrieval crawler does not guarantee citations, and blocking a
    | training crawler does not prevent every other use of public content.
    */
    'robots' => [
        'enabled' => env('AI_SEARCH_ROBOTS_ENABLED', false),

        // Each group: ['user_agent' => '...', 'allow' => [...], 'disallow' => [...]]
        // Empty by default. You must write your own policy.
        'groups' => [
            // ['user_agent' => '*', 'disallow' => ['/admin']],
        ],

        // Extra sitemap URLs. Must be https and on the configured site host.
        'sitemaps' => [],
    ],

    /*
    | XML sitemap served at /sitemap.xml. Only canonical, public, indexable
    | content from registered providers is included.
    | Priority and changefreq are intentionally not emitted.
    */
    'sitemap' => [
        'enabled' => env('AI_SEARCH_SITEMAP_ENABLED', false),
        'path' => 'sitemap.xml',
        'max_urls' => 50000,          // protocol maximum per file
        'cache_ttl' => 3600,          // seconds
    ],

    /*
    | llms.txt (https://llmstxt.org) and optional llms-full.txt.
    |
    | Support for these conventions varies by platform. Publishing them does
    | not mean any AI system is required to read or use them.
    */
    'llms' => [
        'enabled' => env('AI_SEARCH_LLMS_ENABLED', false),
        'path' => 'llms.txt',

        'full_enabled' => env('AI_SEARCH_LLMS_FULL_ENABLED', false),
        'full_path' => 'llms-full.txt',

        'max_entries' => 500,         // links listed in llms.txt
        'full_max_chars' => 500000,   // hard cap for llms-full.txt
        'full_entry_max_chars' => 20000,
        'cache_ttl' => 3600,
    ],

    /*
    | Public routes. They are registered only when the feature above is enabled.
    | Throttling protects the endpoints from scraping spikes.
    */
    'routes' => [
        'middleware' => ['throttle:120,1'],
    ],

    /*
    | Cache for generated resources. Set `store` to null to use the default
    | store. Invalidate with `php artisan ai-search:rebuild`.
    */
    'cache' => [
        'store' => env('AI_SEARCH_CACHE_STORE'),
        'prefix' => 'ai-search',
    ],
];
