<?php

namespace Alnaggar\Laravel\ScopedTranslations\Console\Commands;

use Alnaggar\Laravel\ScopedTranslations\HasScopedTranslations;
use Alnaggar\Laravel\ScopedTranslations\TranslationScopeRegistry;
use Composer\Autoload\ClassLoader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use SplFileObject;
use Throwable;

use function Laravel\Prompts\search;

#[Signature('make:scoped-translation-file
    {class? : Fully qualified class name}
    {--scope= : Generate all files for a registered PHP namespace prefix}
    {--locale= : Locale to generate (defaults to the application fallback locale)}')]
#[Description('Create missing translation files for a class or a registered scope')]
class MakeScopedTranslationFile extends Command
{
    public function handle(TranslationScopeRegistry $registry): int
    {
        $class = $this->argument('class');
        $scope = $this->option('scope');
        $locale = $this->option('locale');
        $interactive = is_null($class) && is_null($scope);

        if (! is_null($class)) {
            $class = ltrim($class, '\\');

            if (is_null($registry->prefixFor($class)) || ! $this->isTranslatable($class)) {
                $this->error("Class [{$class}] must use HasScopedTranslations and belong to a registered scope.");

                return self::INVALID;
            }

            $classes = [$class];
        } else {
            $prefix = is_null($scope) ? null : trim($scope, '\\').'\\';

            if (! is_null($prefix) && ! isset($registry->scopes()[$prefix])) {
                $this->error("Unknown scope [{$scope}]. Use a registered PHP namespace prefix.");

                return self::INVALID;
            }

            $classes = $this->discoverClasses($registry, $prefix);

            if (empty($classes)) {
                $this->warn('No translatable classes found. Run composer dump-autoload -o to refresh the class map.');

                return self::SUCCESS;
            }

            if ($interactive) {
                $selectedClass = search(
                    label: 'Which class needs a translation file?',
                    options: static fn (?string $query): array => array_values(array_filter(
                        $classes,
                        static fn (string $class): bool => stripos($class, $query ?? '') !== false,
                    )),
                    placeholder: 'Search by class name or namespace',
                );

                $classes = [$selectedClass];
            }
        }

        $fallback = $this->laravel->getFallbackLocale();
        $locale ??= $interactive ? $this->ask('Locale', $fallback) : $fallback;

        if (! preg_match('/\A[a-zA-Z0-9]+(?:[-_][a-zA-Z0-9]+)*\z/', $locale)) {
            $this->error("Invalid locale [{$locale}]. Use a locale such as en or pt_BR.");

            return self::INVALID;
        }

        return $this->createFiles($registry, $classes, $locale);
    }

    /** @param non-empty-list<class-string> $classes */
    protected function createFiles(TranslationScopeRegistry $registry, array $classes, string $locale): int
    {
        $namespace = $registry->namespaceFor($classes[0]);
        $directory = $namespace === '*'
            ? lang_path()
            : (app('translator')->getLoader()->namespaces()[$namespace] ?? null);

        if (empty($directory)) {
            $this->error("No translation path for [{$namespace}]. Register it with loadTranslationsFrom().");

            return self::FAILURE;
        }

        $contents = "<?php\n\nreturn [];\n";

        foreach ($classes as $class) {
            $path = "{$directory}/{$locale}/".$registry->groupFor($class).'.php';

            if (File::isFile($path)) {
                $this->warn("Skipped existing file [{$path}].");

                continue;
            }

            File::ensureDirectoryExists(dirname($path));
            $file = new SplFileObject($path, 'x');

            if ($file->fwrite($contents) !== strlen($contents)) {
                $this->error("Could not write [{$path}].");

                return self::FAILURE;
            }

            $this->info("Created [{$path}].");
        }

        return self::SUCCESS;
    }

    /**
     * @return list<class-string>
     */
    protected function discoverClasses(TranslationScopeRegistry $registry, ?string $prefix): array
    {
        $candidates = array_fill_keys(get_declared_classes(), true);

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            $candidates += $loader->getClassMap();
        }

        $classes = [];

        foreach (array_keys($candidates) as $class) {
            $scope = $registry->prefixFor($class);

            if (is_null($scope) || (! is_null($prefix) && $scope !== $prefix)) {
                continue;
            }

            try {
                if ($this->isTranslatable($class)) {
                    $classes[] = $class;
                }
            } catch (Throwable) {
                // A mapped class can depend on an optional package that isn't installed.
                continue;
            }
        }

        usort($classes, static function (string $left, string $right): int {
            $leftParts = explode('\\', $left);
            $rightParts = explode('\\', $right);
            $leftDepth = count($leftParts);
            $rightDepth = count($rightParts);

            for ($index = 0; $index < min($leftDepth, $rightDepth); $index++) {
                if ($leftParts[$index] === $rightParts[$index]) {
                    continue;
                }

                $leftIsClass = $index === $leftDepth - 1;
                $rightIsClass = $index === $rightDepth - 1;

                if ($leftIsClass !== $rightIsClass) {
                    return $leftIsClass ? -1 : 1;
                }

                return $leftParts[$index] <=> $rightParts[$index];
            }

            return $leftDepth <=> $rightDepth;
        });

        return $classes;
    }

    protected function isTranslatable(string $class): bool
    {
        if (! class_exists($class) || ! isset(class_uses_recursive($class)[HasScopedTranslations::class])) {
            return false;
        }

        $reflection = new ReflectionClass($class);

        return ! $reflection->isAnonymous() && ! $reflection->isAbstract();
    }
}
