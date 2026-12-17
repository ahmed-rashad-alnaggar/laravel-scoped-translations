<?php

namespace Tests\Fixtures;

use Alnaggar\Laravel\ScopedTranslations\TranslationScopeRegistry;
use Illuminate\Support\ServiceProvider;
use Tests\Fixtures\Pages\OrderHistory;

final class ShopServiceProvider extends ServiceProvider
{
    public string $title;

    public function register(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/lang', 'shop');

        $this->callAfterResolving(TranslationScopeRegistry::class, static function (TranslationScopeRegistry $registry): void {
            $registry->register('Tests\\Fixtures', 'shop');
        });
    }

    public function boot(): void
    {
        $this->title = OrderHistory::trans('title', locale: 'en');
    }
}
