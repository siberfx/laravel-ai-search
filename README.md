# Laravel AI Search

[![Packagist Version](https://img.shields.io/packagist/v/siberfx/laravel-ai-search?style=flat-square&label=packagist&cacheSeconds=300)](https://packagist.org/packages/siberfx/laravel-ai-search)
[![GitHub Release](https://img.shields.io/github/v/release/siberfx/laravel-ai-search?style=flat-square&label=release&cacheSeconds=300)](https://github.com/siberfx/laravel-ai-search/releases)
[![Total Downloads](https://img.shields.io/packagist/dt/siberfx/laravel-ai-search?style=flat-square&cacheSeconds=300)](https://packagist.org/packages/siberfx/laravel-ai-search)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![Tests](https://img.shields.io/github/actions/workflow/status/siberfx/laravel-ai-search/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/siberfx/laravel-ai-search/actions/workflows/tests.yml)
[![License](https://img.shields.io/github/license/siberfx/laravel-ai-search?style=flat-square)](LICENSE.md)

**Technical SEO and AI-search readiness for Laravel.** Publish a clean `robots.txt`, an XML sitemap, an [llms.txt](https://llmstxt.org) index, an optional `llms-full.txt`, and valid Schema.org JSON-LD, all generated from the public content you choose to expose.

> **Honest scope.** This package makes your site *technically accessible and well-structured*. It cannot make Google, Bing, OpenAI, Anthropic, Perplexity or any other platform index, rank, train on, or cite your site. Platform behaviour is outside the package's control. See [What this package cannot do](#what-this-package-cannot-do).

---

## Contents

- [Features](#features)
- [Requirements and compatibility](#requirements-and-compatibility)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Public endpoints](#public-endpoints)
- [Registering your content](#registering-your-content)
- [Metadata](#metadata)
- [Structured data (JSON-LD)](#structured-data-json-ld)
- [Robots.txt and crawler policy](#robotstxt-and-crawler-policy)
- [Sitemap](#sitemap)
- [llms.txt and llms-full.txt](#llmstxt-and-llms-fulltxt)
- [Artisan commands](#artisan-commands)
- [Configuration reference](#configuration-reference)
- [Events and extension points](#events-and-extension-points)
- [Security and privacy](#security-and-privacy)
- [Avoiding duplicate output](#avoiding-duplicate-output)
- [What this package cannot do](#what-this-package-cannot-do)
- [Testing](#testing)
- [Roadmap](#roadmap)
- [Contributing and license](#contributing-and-license)

---

## Features

| Feature | What it does | Default |
|---|---|---|
| **Metadata** | Title, description, canonical, robots, Open Graph, Twitter cards, hreflang. Escaped, with conflict detection. | Output only when you call it |
| **Structured data** | Organization, WebSite, WebPage, Article/BlogPosting, BreadcrumbList as one `@graph` JSON-LD block | Output only when you call it |
| **robots.txt** | Renders the crawler policy you define; validated; fails closed | Off |
| **XML sitemap** | Canonical, public, indexable URLs only; sitemap index for large sites | Off |
| **llms.txt** | Markdown index of public content in the llmstxt.org layout | Off |
| **llms-full.txt** | Plain-text export of public content, with size caps | Off |
| **Content registry** | One safety gate for every output: public, published, indexable, unrestricted, canonical | Always on |
| **Diagnostics** | Local checks with actionable remediation (`ai-search:check`) | Always available |

Every feature is opt-in. Until you enable one, the package adds **no routes** and changes **no public behaviour**.

## Requirements and compatibility

| Dependency | Supported | Tested locally |
|---|---|---|
| PHP | `^8.4` | 8.5.13 |
| Laravel | `^13.0` | 13.46 |
| Testbench / Pest | `^11.0` / `^4.0` | 11.4 / 4.7 |

> Laravel 12 and PHP 8.4 are not claimed yet. They will be added to this table once the CI matrix has run them green.

## Installation

```bash
composer require siberfx/laravel-ai-search
```

The service provider and the `AiSearch` facade are auto-discovered. Then run the guided installer:

```bash
php artisan ai-search:install
```

The installer publishes `config/ai-search.php` (asking before it overwrites an existing file), explains each public endpoint, and prints the `.env` lines for the features you choose. **It never edits your `.env` or other application files.**

Manual alternative:

```bash
php artisan vendor:publish --tag=ai-search-config
```

> This package has **no database tables**. Analytics (which would need them) is on the roadmap, so no migrations are required today.

## Quick start

1. Set your site in `.env`:

   ```dotenv
   AI_SEARCH_SITE_URL=https://example.com
   AI_SEARCH_SITE_DESCRIPTION="One sentence describing what the site offers."
   AI_SEARCH_SITEMAP_ENABLED=true
   AI_SEARCH_LLMS_ENABLED=true
   ```

2. Register a content provider in `config/ai-search.php`:

   ```php
   'content' => [
       'providers' => [
           \App\AiSearch\PublishedArticlesProvider::class,
       ],
   ],
   ```

3. Check the result:

   ```bash
   php artisan ai-search:check
   php artisan ai-search:rebuild
   curl https://example.com/llms.txt
   ```

## Public endpoints

Routes exist only for enabled features.

| Method | Path | Enabled by | Content type |
|---|---|---|---|
| GET | `/robots.txt` | `AI_SEARCH_ROBOTS_ENABLED` | `text/plain; charset=UTF-8` |
| GET | `/sitemap.xml` | `AI_SEARCH_SITEMAP_ENABLED` | `application/xml; charset=UTF-8` |
| GET | `/sitemap.xml?page=N` | same (only for large sites) | `application/xml; charset=UTF-8` |
| GET | `/llms.txt` | `AI_SEARCH_LLMS_ENABLED` | `text/plain; charset=UTF-8` |
| GET | `/llms-full.txt` | `AI_SEARCH_LLMS_ENABLED` + `AI_SEARCH_LLMS_FULL_ENABLED` | `text/plain; charset=UTF-8` |

Behaviour:

- Responses are rate-limited (`throttle:120,1` by default) and send `X-Content-Type-Options: nosniff`.
- Invalid `?page=` values return a plain `404`.
- A malformed robots policy returns `503` rather than serving a policy that silently differs from the one you wrote.
- There is **no administration API** in this release, so nothing is exposed beyond the public resources above.

## Registering your content

Content comes from classes that implement `ContentProvider`. The package does not know about your models, so you map them yourself.

```php
namespace App\AiSearch;

use Siberfx\AiSearch\Contracts\ContentProvider;
use Siberfx\AiSearch\DTO\ContentEntry;

final class PublishedArticlesProvider implements ContentProvider
{
    public function entries(): iterable
    {
        foreach (Article::query()->published()->lazyById(500) as $article) {
            yield new ContentEntry(
                id: (string) $article->id,
                url: route('articles.show', $article),   // canonical public URL
                title: $article->title,
                description: $article->summary,
                body: $article->body_html,                // sanitised to plain text on output
                type: 'Blog',
                language: 'en',
                publishedAt: $article->published_at,
                modifiedAt: $article->updated_at,
                published: true,
                indexable: ! $article->noindex,
                restricted: false,
            );
        }
    }
}
```

Rules the registry enforces, whatever your provider says:

- Only entries that are **published**, **indexable**, **not restricted**, have a **title**, and have a URL on the **configured site host** are included.
- Duplicate canonical URLs are emitted once.
- Entries are streamed with generators, so large sites do not load every record into memory. Use `lazyById()` or chunked queries.

Check what passed and why others were excluded:

```bash
php artisan ai-search:check --json
```

## Metadata

Use the fluent builder in controllers or Blade. Every value is escaped; invalid URLs and conflicting canonicals throw, so mistakes show up during development.

```php
use Siberfx\AiSearch\Facades\AiSearch;

$head = AiSearch::metadata()
    ->title('Laravel AI Search')
    ->description('Technical discoverability for search and AI answer engines.')
    ->canonical(url()->current())
    ->image(asset('images/cover.png'))
    ->type('article')
    ->locale('en_US')
    ->alternate('tr', url('/tr/guide'))
    ->render();
```

```blade
<head>
    {!! AiSearch::metadata()
        ->title($page->title)
        ->description($page->meta_description)
        ->canonical(route('pages.show', $page))
        ->render() !!}
</head>
```

| Method | Purpose |
|---|---|
| `title()`, `description()` | Visible text; escaped on output |
| `canonical(string $url)` | Must be on the site host. Throws if a different canonical was already set |
| `image(?string $url)` | Any absolute http(s) URL; sets `summary_large_image` |
| `robots(string)`, `noindex()` | Robots meta; `noindex()` emits `noindex,nofollow` |
| `suppress()` | Renders nothing, for pages that must carry no metadata |
| `only([...])`, `except([...])` | Groups: `title`, `description`, `canonical`, `robots`, `open_graph`, `twitter`, `alternates` |
| `warnings()` | Editorial length hints. They never change output |

## Structured data (JSON-LD)

```php
AiSearch::schema()
    ->organization()                       // from config: site.organization
    ->website()
    ->webPage([
        'name' => $page->title,
        'url' => url()->current(),
        'description' => $page->meta_description,
        'datePublished' => $page->published_at,
    ])
    ->breadcrumbs([
        ['name' => 'Home', 'url' => url('/')],
        ['name' => 'Guide', 'url' => url('/guide')],
    ], pageUrl: url()->current())
    ->render();                            // <script type="application/ld+json">…</script>
```

Guarantees:

- **Nothing is invented.** Empty values are dropped. No ratings, prices, authors or dates appear unless you pass them.
- **`@id` references** connect entities across pages (`https://example.com/#organization`, `#website`, `…#webpage`).
- **Conflicts are not overwritten.** Two nodes with the same `@id` and different values keep the first value and record a warning.
- **Missing required properties** (for example `headline` on an Article) skip that node and record a warning.
- **Safe encoding.** JSON is encoded with `HEX_TAG`, `HEX_AMP`, `HEX_APOS` and `HEX_QUOT`, so `</script>` in your data cannot break out of the tag.

Supported types in this release: `Organization`, `WebSite`, `WebPage` (and its common subtypes), `Article`, `BlogPosting`, `NewsArticle`, `BreadcrumbList`. `Person`, `Product`, `Service`, `SoftwareApplication`, `LocalBusiness` and `FAQPage` are planned; you can already emit any type through `->add()`.

> Valid structured data does not guarantee rich results or AI citations. Only mark up content that is visible on the page.

## Robots.txt and crawler policy

The package renders the policy **you** write. It ships with no allow/deny defaults, because the right answer depends on your business.

```php
// config/ai-search.php
'robots' => [
    'enabled' => true,
    'groups' => [
        ['user_agent' => '*', 'disallow' => ['/admin', '/checkout']],
        ['user_agent' => 'GPTBot', 'disallow' => ['/']],       // training crawler
        ['user_agent' => 'OAI-SearchBot', 'allow' => ['/']],    // AI search crawler
    ],
    'sitemaps' => [],   // extra sitemaps; must be on the site host
],
```

Understand the categories before you decide:

| Category | Examples | What blocking it does | What allowing it does |
|---|---|---|---|
| Search crawlers | Googlebot, Bingbot | Stops crawling for that engine's index | Permits indexing; does not guarantee ranking |
| Training crawlers | GPTBot, ClaudeBot | Asks the operator not to use pages for training | Permits collection; does not guarantee use |
| AI retrieval crawlers | OAI-SearchBot, Claude-SearchBot, PerplexityBot | Stops retrieval for that product's answers | Permits retrieval; does **not** guarantee citation |
| User-triggered fetchers | A user pasting your URL into a chat | robots.txt generally does not govern these | Not controllable by robots.txt |

Important limits:

- **robots.txt is a request policy, not access control.** Use authentication or server rules for anything truly private.
- **Blocking a crawler does not remove content that is already indexed** or already collected.
- **User-agent strings can be spoofed.** A match is not proof that a request is genuine.
- Malformed groups or paths (for example a path containing a newline, or a group without rules) throw. The endpoint then returns `503` instead of publishing a policy that quietly differs from yours.

Preview the output before enabling it:

```bash
php artisan ai-search:check
php artisan tinker --execute="echo \Siberfx\AiSearch\Facades\AiSearch::robots();"
```

## Sitemap

- Includes only registry-approved entries: canonical, public, indexable.
- `<lastmod>` is emitted only from dates your provider supplies.
- `<priority>` and `<changefreq>` are intentionally **not** emitted; they do not drive ranking.
- Above `sitemap.max_urls` (default 50,000) the root document becomes a sitemap index pointing at `sitemap.xml?page=N`.
- XML is written with `XMLWriter`, so values are escaped correctly.
- Output is cached for `sitemap.cache_ttl` seconds. Call `ai-search:rebuild` or `AiSearch::flushCache()` after content changes.

> Hreflang alternates inside the sitemap are not generated yet. Use the metadata builder's `alternate()` for on-page hreflang.

## llms.txt and llms-full.txt

- **`/llms.txt`** follows the [llmstxt.org](https://llmstxt.org) layout: an H1 with the site name, a summary blockquote, and H2 sections of Markdown links grouped by your entry `type`. Titles are Markdown-escaped and summaries are single-line.
- **`/llms-full.txt`** (opt-in) contains the sanitised text of each public entry. Scripts, styles and comments are removed entirely. The file is capped at `llms.full_max_chars`. When the cap is reached a notice is appended, so consumers know the output is partial.

Limits of the convention:

- Support for `llms.txt` **varies by platform**. Publishing the file does not oblige any AI system to read or use it.
- `llms-full.txt` republishes your content in bulk. Enable it only for content you are happy to make easily copyable.

## Artisan commands

| Command | Purpose |
|---|---|
| `ai-search:install` | Publish config (asks before overwriting) and explain endpoints |
| `ai-search:status [--json]` | Show which features are enabled |
| `ai-search:check [--json]` | Run local diagnostics. Exits non-zero on failure |
| `ai-search:rebuild` | Invalidate caches and regenerate sitemap and llms resources |

Diagnostics checked today: site URL validity, HTTPS, registered providers, the public-content audit (with exclusion counts), and robots policy validity. **All checks are local.** They make no outbound requests, so they cannot be used for SSRF.

A passing result shows the configuration is consistent. It does **not** mean the site is "AI optimised", indexed, or cited.

## Configuration reference

Full inline documentation lives in [`config/ai-search.php`](config/ai-search.php). Summary:

| Key | Default | Notes |
|---|---|---|
| `enabled` | `true` | Master switch. `false` registers no routes |
| `site.url` | `APP_URL` | Absolute URL. Every emitted URL must be on this origin |
| `site.name`, `site.description`, `site.language` | app name, empty, `en` | Used in llms.txt and metadata |
| `site.organization.*` | empty | Real facts only; empty values are dropped |
| `metadata.title_suffix` | `null` | Appended unless already present |
| `metadata.title_max_length`, `description_max_length` | `60`, `160` | Editorial hints only |
| `content.providers` | `[]` | Class names implementing `ContentProvider` |
| `robots.enabled` | `false` | Opt-in |
| `robots.groups`, `robots.sitemaps` | `[]` | You write the policy |
| `sitemap.enabled` | `false` | Opt-in |
| `sitemap.path`, `sitemap.max_urls`, `sitemap.cache_ttl` | `sitemap.xml`, `50000`, `3600` | |
| `llms.enabled`, `llms.full_enabled` | `false`, `false` | Opt-in |
| `llms.path`, `llms.full_path` | `llms.txt`, `llms-full.txt` | |
| `llms.max_entries` | `500` | Links listed in llms.txt |
| `llms.full_max_chars`, `llms.full_entry_max_chars` | `500000`, `20000` | Size caps |
| `llms.cache_ttl` | `3600` | |
| `routes.middleware` | `['throttle:120,1']` | Applied to all public routes |
| `cache.store`, `cache.prefix` | default store, `ai-search` | Use `array` in tests |

Environment variables: `AI_SEARCH_ENABLED`, `AI_SEARCH_SITE_URL`, `AI_SEARCH_SITE_NAME`, `AI_SEARCH_SITE_DESCRIPTION`, `AI_SEARCH_LANGUAGE`, `AI_SEARCH_ORGANIZATION_NAME`, `AI_SEARCH_ORGANIZATION_URL`, `AI_SEARCH_ORGANIZATION_LOGO`, `AI_SEARCH_ROBOTS_ENABLED`, `AI_SEARCH_SITEMAP_ENABLED`, `AI_SEARCH_LLMS_ENABLED`, `AI_SEARCH_LLMS_FULL_ENABLED`, `AI_SEARCH_CACHE_STORE`.

## Events and extension points

| Event | When |
|---|---|
| `Siberfx\AiSearch\Events\SitemapGenerated` | A sitemap document was generated (cache miss) |
| `Siberfx\AiSearch\Events\LlmResourcesGenerated` | llms.txt or llms-full.txt was generated (cache miss) |

Extension points:

- **Content:** implement `ContentProvider` and register it in `content.providers`.
- **Schema:** call `->add('Type', $id, $properties, $required)` for any Schema.org type.
- **Services:** the manager is bound as `AiSearchManager` and the alias `ai-search`. Rebind it in your container if you need custom behaviour.

## Security and privacy

- **Opt-in.** Nothing is public until you enable it.
- **Same-origin output.** Every page URL the package emits must share the configured site's scheme, host and port. Image and logo URLs may point elsewhere but must be http(s).
- **Rejected inputs:** credentials in URLs, whitespace or control characters, non-http schemes (`javascript:`, `data:`, `file:`), and invalid robots paths or user agents.
- **Escaping:** HTML attributes are escaped, XML is written by `XMLWriter`, and JSON-LD is encoded with HEX flags.
- **Sanitised text:** bodies are stripped of tags, scripts, styles and comments before they reach `llms-full.txt`.
- **Fail closed:** malformed robots policy returns `503`; invalid input to public endpoints returns `404`.
- **No outbound requests.** The package makes no HTTP calls in this release.
- **No secrets in output.** Configuration values are never rendered except the ones you intend to publish (site name, description, your chosen organisation facts).
- **Tenant safety is your responsibility.** In multi-tenant apps, your provider must scope queries to the tenant that owns the public site. The package cannot infer tenancy.

Privacy notes:

- The package stores **nothing**. There is no analytics or tracking in this release.
- Anything you publish through llms.txt, llms-full.txt or the sitemap is public and may be copied, cached or used by third parties. Publish only what you are comfortable making public.
- If you later add analytics on top, avoid storing full IP addresses and full query strings, and check the privacy rules that apply in your jurisdiction.

Report security issues privately through a GitHub security advisory on this repository rather than a public issue.

## Avoiding duplicate output

Your layout may already render a title, description, canonical or sitemap. To avoid duplicates:

```blade
{!! AiSearch::metadata()->title($page->title)->description($page->summary)
    ->only(['open_graph', 'twitter'])->render() !!}
```

- Use `->only()` or `->except()` to emit a subset of tags.
- Don't enable `sitemap.enabled` if another package or your framework already serves `/sitemap.xml`.
- The package never replaces a file that already exists in `public/`. A static `robots.txt` or `llms.txt` is served by your web server first, so the route is never reached.

## What this package cannot do

- It **cannot guarantee** indexing, ranking, inclusion in AI answers, citations, or training decisions by any platform.
- It **cannot make** a site "AI optimised" by passing its checks. Diagnostics measure configuration consistency, not outcomes.
- It **cannot control** user-triggered fetchers or content already collected before a policy change.
- It **cannot verify** that structured data matches the visible page. You are responsible for only marking up visible content.
- It **cannot stop** a determined scraper. robots.txt and llms.txt are conventions, not access control.

## Testing

```bash
composer install
composer test        # Pest: unit, feature and security tests
composer analyse     # Larastan, level 6
composer format      # Laravel Pint
```

The suite uses Pest with Orchestra Testbench. It makes **no network calls** and does not depend on any search engine or AI provider. Security tests cover SSRF-style host injection, XML and HTML injection, JSON-LD breakout, private-content exclusion, malformed robots policies, unauthorised access to nonexistent admin routes, and rate limiting.

CI runs Pint, Larastan, Pest and `composer audit` on every push and pull request.

## Roadmap

Planned for later releases, in rough order:

1. Laravel 12 and PHP 8.4 in the CI matrix, once green.
2. IndexNow submissions for changed URLs, with queue support and host validation.
3. Opt-in crawler and AI-referral analytics with retention pruning.
4. Protected administration API and an optional Blade dashboard.
5. Manual AI visibility test records (user-entered observations only; no scraping of AI platforms).
6. Additional Schema.org types: Person, Product, Service, SoftwareApplication, LocalBusiness, FAQPage.

## Contributing and license

Issues and pull requests are welcome. Please run `composer test`, `composer analyse` and `composer format` before opening a pull request, and add tests for behaviour changes.

Release history is in [CHANGELOG.md](CHANGELOG.md). Architectural decisions are recorded in [DECISIONS.md](DECISIONS.md).

This package is open-sourced under the [MIT License](LICENSE.md).
