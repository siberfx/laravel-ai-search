<?php

use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\DTO\ContentEntry;
use Siberfx\AiSearch\Tests\Fixtures\ArrayContentProvider;

beforeEach(fn () => ArrayContentProvider::reset());
afterEach(fn () => ArrayContentProvider::reset());

test('robots.txt is served as plain text with the configured policy', function () {
    $response = $this->get('/robots.txt');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->getContent())
        ->toContain('Disallow: /admin')
        ->toContain('Sitemap: https://example.com/sitemap.xml');
});

test('sitemap.xml is served as XML and contains only public canonical URLs', function () {
    $response = $this->get('/sitemap.xml');

    $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    expect($response->getContent())
        ->toContain('https://example.com/docs/guide')
        ->not->toContain('/draft')
        ->not->toContain('/noindex')
        ->not->toContain('/account');
});

test('invalid sitemap page parameters return 404 with no redirect or JSON', function (string $query) {
    $this->get('/sitemap.xml?'.$query)->assertNotFound();
})->with(['page=abc', 'page=0', 'page=-1', 'page=99999999', 'page[]=1']);

test('llms.txt and llms-full.txt are served as plain text', function () {
    $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    $this->get('/llms-full.txt')->assertOk()->assertSee('Hello & welcome.', escape: false);
});

test('public resources send caching headers', function () {
    $header = $this->get('/llms.txt')->headers->get('Cache-Control');

    expect($header)->toContain('public')->toContain('max-age=300');
});

test('caches are invalidated when rebuilt', function () {
    $this->get('/llms.txt')->assertDontSee('Brand new page');

    ArrayContentProvider::$entries = [
        new ContentEntry('new', 'https://example.com/new', 'Brand new page'),
    ];

    // Still served from cache until invalidated.
    $this->get('/llms.txt')->assertDontSee('Brand new page');

    app(AiSearchManager::class)->flushCache();

    $this->get('/llms.txt')->assertSee('Brand new page');
});

test('a malformed robots policy fails closed with 503 and reveals nothing', function () {
    config()->set('ai-search.robots.groups', [
        ['user_agent' => "*\nAllow: /", 'disallow' => ['/x']],
    ]);
    app()->forgetInstance(AiSearchManager::class);

    $response = $this->get('/robots.txt');

    $response->assertStatus(503);
    expect($response->getContent())
        ->not->toContain('Allow: /')
        ->not->toContain('User-agent');
});

test('public endpoints are throttled', function () {
    for ($i = 0; $i < 120; $i++) {
        $this->get('/llms.txt');
    }

    $this->get('/llms.txt')->assertStatus(429);
});
