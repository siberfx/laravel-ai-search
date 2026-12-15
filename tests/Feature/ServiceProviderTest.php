<?php

use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\Facades\AiSearch;

test('the manager and facade are registered', function () {
    expect(app(AiSearchManager::class))->toBeInstanceOf(AiSearchManager::class)
        ->and(AiSearch::urls()->siteOrigin())->toBe('https://example.com');
});

test('config is published under the ai-search-config tag', function () {
    $this->artisan('vendor:publish', ['--tag' => 'ai-search-config', '--force' => true])->assertSuccessful();
});

test('providers that do not implement the contract are rejected', function () {
    config()->set('ai-search.content.providers', [stdClass::class]);
    app()->forgetInstance(AiSearchManager::class);

    app(AiSearchManager::class);
})->throws(InvalidArgumentException::class);
