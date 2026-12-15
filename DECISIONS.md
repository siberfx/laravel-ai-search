# Architecture decisions

Short records of decisions that shaped the package. New decisions go at the bottom with a date.

## 1. Vendor and namespace: `siberfx/laravel-ai-search`, `Siberfx\AiSearch`
Matches the other packages in the owner's Packagist account. The spec's placeholder `Vendor\` was replaced.

## 2. Opt-in everything, no routes by default
Routes are registered only for features that are enabled. A fresh install changes no public behaviour. This is covered by `DisabledByDefaultTest`.

## 3. One safety gate for all public output
`ContentRegistry` is the only path from providers to llms.txt, llms-full.txt and the sitemap. It re-checks published, indexable, restricted, title and URL, so a provider mistake cannot leak private content into a second output.

## 4. Configuration passed as an array into `AiSearchManager`
The manager reads a plain array rather than calling `config()` on every method. This keeps the core testable without global state, as the spec requires. The service provider builds it from `config('ai-search')`.

## 5. Fail closed for robots.txt, fail loud for developer input
A malformed robots policy throws and the endpoint returns `503`. Silently dropping a `Disallow` would widen crawling. Developer errors such as conflicting canonicals or invalid image URLs throw `InvalidArgumentException` immediately, so they show up in development.

## 6. Local-only diagnostics
`ai-search:check` makes no HTTP requests. Remote checks (fetching the live homepage, sitemap or robots) would need SSRF controls and are deferred until they can be designed and tested properly.

## 7. Cache invalidation by version number, not tags
Cache keys include a version number held in the cache. Bumping it invalidates every resource and works with any driver. Tags would exclude the file and database drivers.

## 8. Metadata and schema builders are single classes
The spec lists separate builder and renderer classes. Each builder is small, so the renderer is folded into it. Split later only if the code grows.

## 9. Sitemap keeps the URL list in memory
The sitemap needs the full count to decide between a urlset and an index. URLs and dates are small, but this is still O(n). Streaming straight to output is a possible later optimisation.

## 10. No database tables yet
Analytics is the only feature that needs tables. It is deferred, so there are no migrations in this release. Adding them later is additive.

## 11. Priority and changefreq are never emitted
The spec says not to present them as ranking signals. The sitemap omits them.

## 12. Laravel 13 and PHP 8.4+ only, for now
Constraints match what was run locally. Older versions are added to the CI matrix and to `composer.json` only after they pass.

## 13. Pest for tests, Larastan for static analysis, Pint for style
Matches the owner's other packages. Pest tests use the Laravel plugin with Testbench.
