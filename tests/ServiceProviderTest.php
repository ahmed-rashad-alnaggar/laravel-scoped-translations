<?php

namespace Tests;

use Alnaggar\Laravel\ScopedTranslations\TranslationScopeRegistry;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Testing\TestCase;
use Tests\Fixtures\Pages\OrderHistory;
use Tests\Fixtures\ShopServiceProvider;

final class ServiceProviderTest extends TestCase
{
    public function test_the_default_application_scope_and_custom_scopes_share_one_registry(): void
    {
        $registry = app(TranslationScopeRegistry::class);
        $this->assertSame('*', $registry->namespaceFor('App\\Pages\\Home'));
        $registry->register('Tests', 'package');

        $this->assertSame('package', app(TranslationScopeRegistry::class)->namespaceFor(self::class));
    }

    public function test_a_package_provider_can_translate_from_its_registered_scope_during_boot(): void
    {
        RegisterProviders::merge([ShopServiceProvider::class]);
        $this->refreshApplication();

        $this->assertSame('Order history', $this->app->getProvider(ShopServiceProvider::class)->title);
        $this->assertSame('shop::pages/order-history.title', OrderHistory::getTranslationKey('title'));
    }
}
