<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Console;

use Illuminate\Console\Command;
use Siberfx\AiSearch\AiSearchManager;
use Siberfx\AiSearch\Exceptions\InvalidConfigurationException;

class RebuildCommand extends Command
{
    protected $signature = 'ai-search:rebuild';

    protected $description = 'Invalidate cached sitemap and llms resources and regenerate them';

    public function handle(AiSearchManager $manager): int
    {
        $manager->flushCache();

        if ($manager->enabled('sitemap')) {
            $manager->sitemap();
            $this->components->info('Sitemap regenerated.');
        }

        if ($manager->enabled('llms')) {
            $manager->llmsTxt();
            $this->components->info('llms.txt regenerated.');
        }

        if ($manager->enabled('llms_full')) {
            $manager->llmsFullTxt();
            $this->components->info('llms-full.txt regenerated.');
        }

        try {
            $manager->robots();
        } catch (InvalidConfigurationException $exception) {
            $this->components->error('robots.txt policy is invalid: '.$exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
