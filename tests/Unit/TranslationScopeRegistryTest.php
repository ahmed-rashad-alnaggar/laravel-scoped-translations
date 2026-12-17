<?php

namespace Tests\Unit;

use Alnaggar\Laravel\ScopedTranslations\TranslationScopeRegistry;
use PHPUnit\Framework\TestCase;

final class TranslationScopeRegistryTest extends TestCase
{
    public function test_prefixes_match_only_complete_namespace_segments(): void
    {
        $registry = new TranslationScopeRegistry;
        $registry->register('\\Tests\\Unit\\');

        $this->assertSame(['Tests\\Unit\\' => '*'], $registry->scopes());
        $this->assertNull($registry->namespaceFor('Tests\\Units\\Other'));
        $this->assertSame('*', $registry->namespaceFor(self::class));
    }

    public function test_a_later_more_specific_scope_applies_to_previously_resolved_classes(): void
    {
        $registry = new TranslationScopeRegistry;
        $registry->register('Tests', 'general');
        $this->assertSame('general', $registry->namespaceFor(self::class));

        $registry->register('Tests\\Unit', 'specific');
        $this->assertSame('specific', $registry->namespaceFor(self::class));

        $registry->register('Tests', 'fallback');
        $this->assertSame('specific', $registry->namespaceFor(self::class));
        $registry->register('Tests\\Unit', 'updated');
        $this->assertSame('updated', $registry->namespaceFor(self::class));
    }
}
