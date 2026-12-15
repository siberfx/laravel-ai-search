<?php

declare(strict_types=1);

namespace Siberfx\AiSearch;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Siberfx\AiSearch\Console\CheckCommand;
use Siberfx\AiSearch\Console\InstallCommand;
use Siberfx\AiSearch\Console\RebuildCommand;
use Siberfx\AiSearch\Console\StatusCommand;
use Siberfx\AiSearch\Contracts\ContentProvider;
use Siberfx\AiSearch\Http\Controllers\PublicResourceController;

class AiSearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-search.php', 'ai-search');

        $this->app->singleton(AiSearchManager::class, function ($app) {
            $manager = new AiSearchManager(
                (array) $app['config']->get('ai-search', []),
                $app['cache'],
                $app['events'],
            );

            // Providers are resolved from the container so their dependencies are injected.
            foreach ((array) $app['config']->get('ai-search.content.providers', []) as $provider) {
                $instance = $app->make($provider);

                if (! $instance instanceof ContentProvider) {
                    throw new \InvalidArgumentException(sprintf('[%s] must implement %s.', $provider, ContentProvider::class));
                }

                $manager->content()->register($instance);
            }

            return $manager;
        });

        $this->app->alias(AiSearchManager::class, 'ai-search');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/ai-search.php' => config_path('ai-search.php'),
        ], 'ai-search-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                StatusCommand::class,
                CheckCommand::class,
                RebuildCommand::class,
            ]);
        }

        $this->registerRoutes();
    }

    /**
     * Public routes exist only for enabled features. Nothing is registered by default.
     */
    private function registerRoutes(): void
    {
        $manager = $this->app->make(AiSearchManager::class);

        if (! $manager->enabled('robots') && ! $manager->enabled('sitemap') && ! $manager->enabled('llms')) {
            return;
        }

        Route::middleware((array) config('ai-search.routes.middleware', []))
            ->group(function () use ($manager) {
                if ($manager->enabled('robots')) {
                    Route::get('/robots.txt', [PublicResourceController::class, 'robots'])
                        ->name('ai-search.robots');
                }

                if ($manager->enabled('sitemap')) {
                    Route::get('/'.ltrim((string) config('ai-search.sitemap.path', 'sitemap.xml'), '/'), [PublicResourceController::class, 'sitemap'])
                        ->name('ai-search.sitemap');
                }

                if ($manager->enabled('llms')) {
                    Route::get('/'.ltrim((string) config('ai-search.llms.path', 'llms.txt'), '/'), [PublicResourceController::class, 'llms'])
                        ->name('ai-search.llms');
                }

                if ($manager->enabled('llms_full')) {
                    Route::get('/'.ltrim((string) config('ai-search.llms.full_path', 'llms-full.txt'), '/'), [PublicResourceController::class, 'llmsFull'])
                        ->name('ai-search.llms-full');
                }
            });
    }
}
