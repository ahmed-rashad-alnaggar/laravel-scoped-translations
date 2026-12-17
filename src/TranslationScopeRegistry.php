<?php

namespace Alnaggar\Laravel\ScopedTranslations;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use LogicException;

class TranslationScopeRegistry
{
    /**
     * Mapped as [Class Prefix => Translation Namespace].
     *
     * @var array<string, string>
     */
    protected array $scopes = [];

    /**
     * Mapped as [Class => Class Prefix].
     *
     * @var array<class-string, string>
     */
    protected array $classPrefixCache = [];

    public function register(string $classPrefix, ?string $translationNamespace = null): void
    {
        $classPrefix = trim($classPrefix, '\\').'\\';

        $this->scopes[$classPrefix] = $translationNamespace ?? '*';
        $this->classPrefixCache = [];

        // Keep longest prefixes first so deeper class namespaces match before parent ones.
        uksort(
            $this->scopes,
            static fn (string $left, string $right): int => strlen($right) <=> strlen($left)
        );
    }

    /**
     * @param  class-string  $class
     *
     * @internal
     */
    public function prefixFor(string $class): ?string
    {
        return $this->classPrefixCache[$class] ??= Arr::first(
            array_keys($this->scopes),
            static fn (string $prefix): bool => Str::startsWith($class, $prefix)
        );
    }

    /**
     * @param  class-string  $class
     */
    public function namespaceFor(string $class): ?string
    {
        $prefix = $this->prefixFor($class);

        return ! is_null($prefix) ? $this->scopes[$prefix] : null;
    }

    /**
     * @param  class-string  $class
     *
     * @internal
     */
    public function groupFor(string $class): string
    {
        $prefix = $this->prefixFor($class);

        if (is_null($prefix)) {
            throw new LogicException('No translation scope registered for class ['.$class.']. Register its namespace with TranslationScopeRegistry::register().');
        }

        return collect(explode('\\', Str::after($class, $prefix)))
            ->map(static fn (string $segment): string => Str::kebab($segment))
            ->implode('/');
    }

    /**
     * @return array<string, string>
     */
    public function scopes(): array
    {
        return $this->scopes;
    }
}
