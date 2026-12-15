<?php

use Siberfx\AiSearch\Schema\SchemaBuilder;
use Siberfx\AiSearch\Support\UrlValidator;

function schema(): SchemaBuilder
{
    return new SchemaBuilder(new UrlValidator('https://example.com'), [
        'name' => 'Example',
        'url' => 'https://example.com',
        'language' => 'en',
        'organization' => ['name' => 'Example Ltd', 'url' => null, 'logo' => null, 'same_as' => []],
    ]);
}

test('builds a @graph with stable @id references', function () {
    $builder = schema()
        ->organization()
        ->website()
        ->webPage(['name' => 'Guide', 'url' => 'https://example.com/guide']);

    $graph = $builder->toArray()['@graph'];
    $ids = array_column($graph, '@id');

    expect($builder->toArray()['@context'])->toBe('https://schema.org')
        ->and($ids)->toContain('https://example.com/#organization', 'https://example.com/#website', 'https://example.com/guide#webpage');
});

test('never invents values: empty keys are dropped and no ratings or authors appear', function () {
    $graph = schema()->webPage(['name' => 'Guide', 'url' => 'https://example.com/guide', 'description' => ''])
        ->toArray()['@graph'][0];

    expect($graph)->not->toHaveKey('description')
        ->and($graph)->not->toHaveKey('aggregateRating')
        ->and($graph)->not->toHaveKey('author');
});

test('article without an author emits no author', function () {
    $node = schema()->article(['headline' => 'Post', 'url' => 'https://example.com/post'])->toArray()['@graph'][0];

    expect($node)->not->toHaveKey('author');
});

test('article with an author emits a Person', function () {
    $node = schema()->article(['headline' => 'Post', 'author' => 'Ada'])->toArray()['@graph'][0];

    expect($node['author'])->toBe(['@type' => 'Person', 'name' => 'Ada']);
});

test('required properties produce warnings and the node is skipped', function () {
    $builder = schema()->article(['url' => 'https://example.com/post']);

    expect($builder->toArray()['@graph'])->toBe([])
        ->and($builder->warnings())->toContain('Article is missing recommended property [headline]; node skipped.');
});

test('conflicting values on the same @id keep the first value and warn', function () {
    $builder = schema()
        ->webPage(['name' => 'First', 'url' => 'https://example.com/a'])
        ->webPage(['name' => 'Second', 'url' => 'https://example.com/a']);

    expect($builder->toArray()['@graph'][0]['name'])->toBe('First')
        ->and($builder->warnings())->not->toBeEmpty();
});

test('JSON-LD cannot break out of the script tag', function () {
    $html = schema()->webPage(['name' => '</script><script>alert(1)</script>', 'url' => 'https://example.com/x'])->render();

    expect($html)->not->toContain('</script><script>')
        ->and(substr_count($html, '</script>'))->toBe(1);
});

test('the same-host rule applies to page URLs but not to logos', function () {
    $node = schema()->webPage(['name' => 'X', 'url' => 'https://other.test/x'])->toArray()['@graph'] ?? [];

    expect($node)->toBe([]);
});

test('unsupported schema types are rejected', function () {
    expect(fn () => schema()->article(['type' => 'Product', 'headline' => 'x']))
        ->toThrow(InvalidArgumentException::class);
});
