<?php

use Siberfx\AiSearch\Content\ContentRegistry;
use Siberfx\AiSearch\DTO\ContentEntry;
use Siberfx\AiSearch\Llm\LlmFullTxtGenerator;
use Siberfx\AiSearch\Llm\LlmTxtGenerator;
use Siberfx\AiSearch\Support\UrlValidator;
use Siberfx\AiSearch\Tests\Fixtures\ArrayContentProvider;

function llmsRegistry(array $entries = []): ContentRegistry
{
    ArrayContentProvider::$entries = $entries ?: null;

    return (new ContentRegistry(new UrlValidator('https://example.com')))
        ->register(new ArrayContentProvider);
}

afterEach(fn () => ArrayContentProvider::reset());

test('llms.txt has the H1, summary, sections and only public canonical links', function () {
    $body = (new LlmTxtGenerator(llmsRegistry(), [
        'name' => 'Example', 'description' => 'Short summary.', 'language' => 'en', 'url' => 'https://example.com',
    ], 500))->render();

    expect($body)
        ->toStartWith("# Example\n\n> Short summary.\n")
        ->toContain('## Pages')
        ->toContain('## Docs')
        ->toContain('- [Guide \[v2\]](https://example.com/docs/guide): How to use the product.')
        ->not->toContain('/draft')
        ->not->toContain('/noindex')
        ->not->toContain('/account');
});

test('llms.txt respects the entry cap', function () {
    $many = array_map(
        fn ($i) => new ContentEntry("p{$i}", "https://example.com/p{$i}", "Page {$i}"),
        range(1, 10),
    );

    $body = (new LlmTxtGenerator(llmsRegistry($many), ['name' => 'Example'], 3))->render();

    expect(substr_count($body, '- ['))->toBe(3);
});

test('llms-full.txt sanitises bodies and never includes scripts', function () {
    $body = (new LlmFullTxtGenerator(llmsRegistry(), ['name' => 'Example'], 100000, 20000))->render();

    expect($body)
        ->toContain('Hello & welcome.')
        ->not->toContain('alert(1)')
        ->not->toContain('<script')
        ->not->toContain('Hidden')
        ->not->toContain('Draft');
});

test('llms-full.txt stops at the size cap and says so', function () {
    $body = (new LlmFullTxtGenerator(llmsRegistry(), ['name' => 'Example'], 120, 20000))->render();

    expect(mb_strlen($body))->toBeLessThanOrEqual(120 + 200)
        ->and($body)->toContain('Output stopped at the configured size limit');
});
