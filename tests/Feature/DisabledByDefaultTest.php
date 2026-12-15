<?php

namespace Siberfx\AiSearch\Tests\Feature;

use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\Tests\TestCase;

/**
 * Nothing is public until an administrator enables it.
 */
class DisabledByDefaultTest extends TestCase
{
    protected function aiSearchConfig(): array
    {
        $config = require dirname(__DIR__, 2).'/config/ai-search.php';
        $config['content']['providers'] = [];

        return $config;
    }

    public function test_no_public_routes_are_registered_by_default(): void
    {
        $this->get('/robots.txt')->assertNotFound();
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/llms.txt')->assertNotFound();
        $this->get('/llms-full.txt')->assertNotFound();
    }

    public function test_the_master_switch_disables_the_package(): void
    {
        config()->set('ai-search.enabled', false);
        config()->set('ai-search.llms.enabled', true);
        app()->forgetInstance(AiSearchManager::class);

        $this->assertFalse(app(AiSearchManager::class)->enabled('llms'));
    }
}
