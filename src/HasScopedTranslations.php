<?php

namespace Alnaggar\Laravel\ScopedTranslations;

use Countable;

trait HasScopedTranslations
{
    public static function getTranslationKey(string $key): string
    {
        $registry = app(TranslationScopeRegistry::class);
        $group = $registry->groupFor(static::class);
        $namespace = $registry->namespaceFor(static::class);

        return "{$namespace}::{$group}.{$key}";
    }

    public static function trans(string $key, array $replace = [], ?string $locale = null): array|string
    {
        return trans(static::getTranslationKey($key), $replace, $locale);
    }

    public static function transChoice(string $key, Countable|int|float|array $number, array $replace = [], ?string $locale = null): string
    {
        return trans_choice(static::getTranslationKey($key), $number, $replace, $locale);
    }
}
