<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\Console;

use Illuminate\Console\Command;

/**
 * Guided setup. It publishes the config (asking before overwriting), explains
 * each public endpoint and prints the environment variables to enable.
 * It never edits .env or other application files.
 */
class InstallCommand extends Command
{
    protected $signature = 'ai-search:install {--force : Overwrite config/ai-search.php without asking}';

    protected $description = 'Publish the AI search configuration and explain the public endpoints';

    public function handle(): int
    {
        $target = config_path('ai-search.php');

        if (! file_exists($target) || $this->option('force') || $this->confirm('config/ai-search.php already exists. Overwrite it?', false)) {
            $this->call('vendor:publish', ['--tag' => 'ai-search-config', '--force' => true]);
            $this->components->info('Configuration published to config/ai-search.php.');
        } else {
            $this->components->warn('Kept your existing config/ai-search.php.');
        }

        $this->newLine();
        $this->components->info('Public endpoints (each one is off until you enable it):');
        $this->line('  /robots.txt       crawler request policy you define');
        $this->line('  /sitemap.xml      canonical, public, indexable registered content');
        $this->line('  /llms.txt         optional Markdown index of public content');
        $this->line('  /llms-full.txt    optional plain-text export of public content');

        $this->newLine();
        $this->components->info('Add the features you want to .env (this command does not edit .env):');

        if ($this->confirm('Enable sitemap.xml?', false)) {
            $this->line('  AI_SEARCH_SITEMAP_ENABLED=true');
        }

        if ($this->confirm('Enable llms.txt?', false)) {
            $this->line('  AI_SEARCH_LLMS_ENABLED=true');
        }

        if ($this->confirm('Enable llms-full.txt (publishes full text of registered content)?', false)) {
            $this->line('  AI_SEARCH_LLMS_ENABLED=true');
            $this->line('  AI_SEARCH_LLMS_FULL_ENABLED=true');
        }

        if ($this->confirm('Enable robots.txt generation? (you must define its groups in config)', false)) {
            $this->line('  AI_SEARCH_ROBOTS_ENABLED=true');
        }

        $this->newLine();
        $this->components->info('Next steps');
        $this->line('  1. Set AI_SEARCH_SITE_URL and AI_SEARCH_SITE_DESCRIPTION.');
        $this->line('  2. Register at least one ContentProvider under content.providers.');
        $this->line('  3. Run: php artisan ai-search:check');
        $this->line('  4. Run: php artisan ai-search:rebuild');

        $this->newLine();
        $this->components->warn('Security: only register content that is public. Public URLs are visible to anyone, and crawlers and AI platforms may store them. robots.txt is not access control.');

        return self::SUCCESS;
    }
}
