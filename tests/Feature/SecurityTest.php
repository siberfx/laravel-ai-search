<?php

use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\DTO\ContentEntry;
use Siberfx\AiSearch\Tests\Fixtures\ArrayContentProvider;

beforeEach(fn () => ArrayContentProvider::reset());
afterEach(fn () => ArrayContentProvider::reset());

test('there is no administration surface on the public site', function () {
    $this->getJson('/ai-search/settings')->assertNotFound();
    $this->putJson('/ai-search/settings', ['enabled' => false])->assertNotFound();
    $this->get('/ai-search/health')->assertNotFound();
});

test('SSRF attempt: a sitemap entry for another host is never served', function () {
    config()->set('ai-search.robots.sitemaps', ['https://169.254.169.254/latest/meta-data']);
    app()->forgetInstance(AiSearchManager::class);

    $this->get('/robots.txt')->assertStatus(503);
});

test('a private entry injected by a provider never reaches any public resource', function () {
    ArrayContentProvider::$entries = [
        new ContentEntry('secret', 'https://example.com/internal', 'Internal', body: 'API_KEY=sk-123', restricted: true),
        new ContentEntry('pub', 'https://example.com/public', 'Public', body: 'Visible text'),
    ];
    app(AiSearchManager::class)->flushCache();

    foreach (['/sitemap.xml', '/llms.txt', '/llms-full.txt'] as $path) {
        $content = $this->get($path)->getContent();

        expect($content)->not->toContain('internal')
            ->and($content)->not->toContain('API_KEY')
            ->and($content)->not->toContain('sk-123');
    }
});

test('XML payloads in titles and URLs are escaped in the sitemap', function () {
    ArrayContentProvider::$entries = [
        new ContentEntry('x', 'https://example.com/a?b=1&c=<2>', 'Tom & Jerry'),
    ];
    app(AiSearchManager::class)->flushCache();

    $xml = $this->get('/sitemap.xml')->getContent();

    expect($xml)->toContain('https://example.com/a?b=1&amp;c=&lt;2&gt;');
    expect(fn () => new SimpleXMLElement($xml))->not->toThrow(Exception::class);
});

test('malicious HTML in bodies never produces active markup in llms-full.txt', function () {
    ArrayContentProvider::$entries = [
        new ContentEntry('m', 'https://example.com/m', 'Malicious', body: '<img src=x onerror=alert(1)><script>steal()</script>Text'),
    ];
    app(AiSearchManager::class)->flushCache();

    $text = $this->get('/llms-full.txt')->getContent();

    expect($text)->not->toContain('<script')
        ->and($text)->not->toContain('onerror')
        ->and($text)->toContain('Text');
});

test('the metadata builder rejects javascript: canonicals', function () {
    expect(fn () => app(AiSearchManager::class)->metadata()->canonical('javascript:alert(1)'))
        ->toThrow(InvalidArgumentException::class);
});
