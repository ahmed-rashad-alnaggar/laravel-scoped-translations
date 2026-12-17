<?php

namespace Tests\Feature;

use Alnaggar\Laravel\ScopedTranslations\HasScopedTranslations;
use Alnaggar\Laravel\ScopedTranslations\TranslationScopeRegistry;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Lang;
use LogicException;
use Tests\Fixtures\Pages\OrderHistory;

final class HasScopedTranslationsTest extends TestCase
{
    use HasScopedTranslations;

    public function test_translations_use_the_class_path_and_support_replacements_and_locales(): void
    {
        app(TranslationScopeRegistry::class)->register('Tests', 'shop');
        Lang::addLines(['feature/has-scoped-translations-test.labels.title' => 'Bonjour :name'], 'fr', 'shop');

        $this->assertSame('shop::feature/has-scoped-translations-test.labels.title', self::getTranslationKey('labels.title'));
        $this->assertSame('Bonjour Sam', self::trans('labels.title', ['name' => 'Sam'], 'fr'));
        $this->assertSame(['title' => 'Bonjour :name'], self::trans('labels', [], 'fr'));
    }

    public function test_an_inherited_trait_uses_the_subclass_namespace_and_name(): void
    {
        app(TranslationScopeRegistry::class)->register('Tests\\Fixtures\\Pages', 'shop');

        $this->assertSame('shop::order-history.title', OrderHistory::getTranslationKey('title'));
    }

    public function test_pluralization_uses_the_scoped_key_and_the_requested_count(): void
    {
        app(TranslationScopeRegistry::class)->register(__NAMESPACE__);
        Lang::addLines(['has-scoped-translations-test.items' => 'One item|:count items'], 'en');

        $this->assertSame('One item', self::transChoice('items', 1));
        $this->assertSame('3 items', self::transChoice('items', [1, 2, 3], locale: 'en'));
    }

    public function test_an_unregistered_class_is_identified_in_the_exception(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(self::class);

        self::trans('title');
    }
}
