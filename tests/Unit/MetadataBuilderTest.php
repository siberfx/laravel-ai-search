<?php

use Siberfx\AiSearch\Metadata\MetadataBuilder;
use Siberfx\AiSearch\Support\UrlValidator;

function metadata(array $overrides = []): MetadataBuilder
{
    return new MetadataBuilder(new UrlValidator('https://example.com'), array_merge([
        'title_suffix' => ' | Example',
        'title_max_length' => 60,
        'description_max_length' => 160,
        'site_name' => 'Example',
        'language' => 'en',
    ], $overrides));
}

test('renders core tags with escaped attribute values', function () {
    $html = metadata()
        ->title('Tom & "Jerry"')
        ->description("Line one\n<script>")
        ->canonical('https://example.com/a')
        ->render();

    expect($html)
        ->toContain('<title>Tom &amp; &quot;Jerry&quot; | Example</title>')
        ->toContain('<meta name="description" content="Line one &lt;script&gt;">')
        ->toContain('<link rel="canonical" href="https://example.com/a">')
        ->toContain('<meta property="og:url" content="https://example.com/a">');
});

test('does not double the title suffix', function () {
    expect(metadata()->title('Pricing | Example')->render())->toContain('<title>Pricing | Example</title>');
});

test('conflicting canonical URLs throw instead of silently emitting', function () {
    metadata()->canonical('https://example.com/a')->canonical('https://example.com/b');
})->throws(InvalidArgumentException::class, 'Conflicting canonical');

test('the same canonical twice is allowed', function () {
    expect(fn () => metadata()->canonical('https://example.com/a')->canonical('https://example.com/a'))
        ->not->toThrow(InvalidArgumentException::class);
});

test('canonical and image URLs are validated', function () {
    expect(fn () => metadata()->canonical('javascript:alert(1)'))->toThrow(InvalidArgumentException::class);
    expect(fn () => metadata()->image('ftp://cdn.example.net/a.png'))->toThrow(InvalidArgumentException::class);
});

test('noindex emits robots noindex and suppress emits nothing', function () {
    expect(metadata()->noindex()->render())->toContain('content="noindex,nofollow"');
    expect(metadata()->title('Hidden')->suppress()->render())->toBe('');
});

test('only() and except() control which groups are rendered', function () {
    $builder = metadata()->title('A')->description('B')->canonical('https://example.com/a');

    expect($builder->only(['canonical'])->render())
        ->toBe('<link rel="canonical" href="https://example.com/a">');

    expect(metadata()->title('A')->description('B')->except(['title', 'open_graph', 'twitter'])->render())
        ->toBe('<meta name="description" content="B">');
});

test('twitter card is large only when an image is provided', function () {
    expect(metadata()->title('A')->render())->toContain('summary')
        ->and(metadata()->title('A')->image('https://example.com/i.png')->render())->toContain('summary_large_image');
});

test('alternates require valid language tags and site URLs', function () {
    $html = metadata()->alternate('tr', 'https://example.com/tr')->render();

    expect($html)->toContain('<link rel="alternate" hreflang="tr" href="https://example.com/tr">');
    expect(fn () => metadata()->alternate('x y', 'https://example.com/tr'))->toThrow(InvalidArgumentException::class);
});

test('warnings are editorial hints and never change output', function () {
    $builder = metadata()->title(str_repeat('a', 80))->description(str_repeat('b', 200));

    expect($builder->warnings())->toHaveCount(2);
    expect($builder->render())->toContain(str_repeat('a', 80));
});
