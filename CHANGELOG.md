# Changelog

All notable changes to this project are documented here. This project follows [Semantic Versioning](https://semver.org).

## [1.0.0] - 2026-12-15

### Added
- Package foundation: service provider with auto-discovery, `AiSearch` facade, publishable configuration.
- Metadata builder: title, description, canonical, robots, Open Graph, Twitter cards, hreflang alternates, with escaping and conflict detection.
- Schema.org JSON-LD builder: Organization, WebSite, WebPage, Article/BlogPosting, BreadcrumbList, with `@id` references and no invented values.
- Content registry with a safety gate (published, indexable, unrestricted, canonical URL on the site host, de-duplicated).
- `/robots.txt` generator with validation; fails closed with 503 on malformed policy.
- `/sitemap.xml` generator with sitemap index for large sites and cache.
- `/llms.txt` and optional `/llms-full.txt` generators with size limits.
- Commands: `ai-search:install`, `ai-search:status`, `ai-search:check`, `ai-search:rebuild`, all with `--json` where applicable.
- Local diagnostics (no outbound network requests).
- Pest test suite (unit, feature and security tests) and Larastan level 6.
