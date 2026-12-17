<?php

namespace Alnaggar\Laravel\ScopedTranslations;

use Alnaggar\Laravel\ScopedTranslations\Console\Commands\MakeScopedTranslationFile;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

class ScopedTranslationsServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->singleton(TranslationScopeRegistry::class, static function (): TranslationScopeRegistry {
            $registry = new TranslationScopeRegistry;
            $registry->register('App');

            return $registry;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([MakeScopedTranslationFile::class]);
        }
    }

    /**
     * @return list<class-string>
     */
    public function provides(): array
    {
        return [TranslationScopeRegistry::class];
    }
}
