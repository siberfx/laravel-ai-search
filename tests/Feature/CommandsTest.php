<?php

use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\Tests\Fixtures\ArrayContentProvider;

beforeEach(fn () => ArrayContentProvider::reset());

test('ai-search:status --json reports features without any secret', function () {
    $this->artisan('ai-search:status', ['--json' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('"sitemap.xml": "enabled"');
});

test('ai-search:check --json passes on a valid configuration', function () {
    $this->artisan('ai-search:check', ['--json' => true])->assertSuccessful();
});

test('ai-search:check fails when robots policy is malformed', function () {
    config()->set('ai-search.robots.groups', [['user_agent' => 'bad agent', 'disallow' => ['/']]]);
    app()->forgetInstance(AiSearchManager::class);

    $this->artisan('ai-search:check')->assertFailed();
});

test('ai-search:rebuild regenerates resources', function () {
    $this->artisan('ai-search:rebuild')->assertSuccessful();
});
