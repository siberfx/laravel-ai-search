<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Console;

use Illuminate\Console\Command;
use Siberfx\AiSearch\AiSearchManager;

class StatusCommand extends Command
{
    protected $signature = 'ai-search:status {--json : Output machine-readable JSON}';

    protected $description = 'Show which AI search features are enabled';

    public function handle(AiSearchManager $manager): int
    {
        $features = [
            'package' => $manager->enabled('robots') || $manager->enabled('sitemap') || $manager->enabled('llms') ? 'enabled' : 'disabled',
            'robots.txt' => $manager->enabled('robots') ? 'enabled' : 'disabled',
            'sitemap.xml' => $manager->enabled('sitemap') ? 'enabled' : 'disabled',
            'llms.txt' => $manager->enabled('llms') ? 'enabled' : 'disabled',
            'llms-full.txt' => $manager->enabled('llms_full') ? 'enabled' : 'disabled',
        ];

        $data = [
            'site_url' => $manager->urls()->siteOrigin(),
            'content_providers' => $manager->content()->providerCount(),
            'features' => $features,
        ];

        if ($this->option('json')) {
            $this->line(json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->components->twoColumnDetail('Site URL', (string) ($data['site_url'] ?? 'not configured'));
        $this->components->twoColumnDetail('Content providers', (string) $data['content_providers']);

        foreach ($features as $name => $state) {
            $this->components->twoColumnDetail($name, $state);
        }

        return self::SUCCESS;
    }
}
