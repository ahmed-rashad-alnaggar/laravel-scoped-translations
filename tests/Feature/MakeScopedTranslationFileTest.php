<?php

namespace Tests\Feature;

use Alnaggar\Laravel\ScopedTranslations\TranslationScopeRegistry;
use Composer\Autoload\ClassLoader;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Fixtures\Page;
use Tests\Fixtures\Pages\OrderDetails;
use Tests\Fixtures\Pages\OrderHistory;
use Tests\Fixtures\ShopServiceProvider;
use Tests\Fixtures\Storefront;

final class MakeScopedTranslationFileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $disk = Storage::fake('translations');
        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($disk->path('')));
        $this->app->useLangPath($disk->path('lang'));
        app(TranslationScopeRegistry::class)->register('Tests\\Fixtures');

        // Keep the picker fixtures available with an unoptimized Composer autoloader.
        class_exists(Storefront::class);
        class_exists(OrderDetails::class);
        class_exists(OrderHistory::class);
    }

    public function test_a_class_generates_an_empty_translation_array_in_the_fallback_locale(): void
    {
        config(['app.fallback_locale' => 'fr']);

        $status = Artisan::call('make:scoped-translation-file', ['class' => OrderHistory::class]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame([], require lang_path('fr/pages/order-history.php'));
    }

    public function test_the_picker_filters_by_partial_class_name_without_matching_case(): void
    {
        $command = new CommandTester(Artisan::all()['make:scoped-translation-file']);
        $command->setInputs(['hist', '0', 'pt_BR']);

        $status = $command->execute([]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(['lang/pt_BR/pages/order-history.php'], Storage::disk('translations')->allFiles());
    }

    public function test_the_picker_lists_classes_before_child_namespaces_and_sorts_siblings_alphabetically(): void
    {
        $command = new CommandTester(Artisan::all()['make:scoped-translation-file']);
        $command->setInputs(['', '0', 'en']);

        $status = $command->execute([]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(['lang/en/storefront.php'], Storage::disk('translations')->allFiles());
        $this->assertMatchesRegularExpression('/Storefront.*OrderDetails.*OrderHistory/s', $command->getDisplay());
    }

    public function test_a_scope_generates_direct_and_inherited_translations_in_the_package_directory(): void
    {
        $disk = Storage::disk('translations');
        Lang::addNamespace('panels:admin', $disk->path('resources/lang'));
        app(TranslationScopeRegistry::class)->register('Tests\\Fixtures', 'panels:admin');

        $status = Artisan::call('make:scoped-translation-file', ['--scope' => 'Tests\\Fixtures', '--locale' => 'ar']);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame([
            'resources/lang/ar/pages/order-details.php',
            'resources/lang/ar/pages/order-history.php',
            'resources/lang/ar/storefront.php',
        ], $disk->allFiles());
    }

    public function test_discovery_loads_mapped_classes_only_in_the_selected_scope_and_skips_unmapped_files(): void
    {
        $disk = Storage::disk('translations');
        $disk->put('src/Report.php', '<?php namespace Shop; class Report extends \Tests\Fixtures\Page {}');
        $disk->put('src/Draft.php', '<?php namespace Shop; class Draft extends \Tests\Fixtures\Page {}');
        $disk->put('src/Unavailable.php', '<?php namespace Shop; class Unavailable extends MissingDependency {}');
        $disk->put('src/Admin.php', '<?php namespace Other; class Admin extends \Tests\Fixtures\Page {}');

        $loader = new ClassLoader($disk->path('vendor'));
        $loader->addPsr4('Shop\\', $disk->path('src'));
        $loader->addClassMap([
            'Shop\\Report' => $disk->path('src/Report.php'),
            'Shop\\Unavailable' => $disk->path('src/Unavailable.php'),
            'Other\\Admin' => $disk->path('src/Admin.php'),
        ]);
        $loader->register(true);
        $this->beforeApplicationDestroyed($loader->unregister(...));
        app(TranslationScopeRegistry::class)->register('Shop');
        app(TranslationScopeRegistry::class)->register('Other');

        $status = Artisan::call('make:scoped-translation-file', ['--scope' => 'Shop', '--locale' => 'en']);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(['lang/en/report.php'], $disk->allFiles('lang'));
        $this->assertFalse(class_exists('Shop\\Draft', false));
        $this->assertFalse(class_exists('Other\\Admin', false));
    }

    public function test_generating_a_scope_preserves_existing_translations(): void
    {
        $disk = Storage::disk('translations');
        $disk->put('lang/en/pages/order-history.php', '<?php return ["title" => "History"];');

        $status = Artisan::call('make:scoped-translation-file', ['--scope' => 'Tests\\Fixtures', '--locale' => 'en']);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(['title' => 'History'], require lang_path('en/pages/order-history.php'));
        $this->assertSame([], require lang_path('en/pages/order-details.php'));
    }

    public function test_generating_a_parent_scope_excludes_classes_owned_by_a_nested_scope(): void
    {
        app(TranslationScopeRegistry::class)->register('Tests\\Fixtures\\Pages');

        $status = Artisan::call('make:scoped-translation-file', ['--scope' => 'Tests\\Fixtures', '--locale' => 'en']);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame(['lang/en/storefront.php'], Storage::disk('translations')->allFiles());
    }

    public function test_a_missing_package_translation_path_does_not_write_to_the_application(): void
    {
        app(TranslationScopeRegistry::class)->register('Tests\\Fixtures', 'shop');

        $status = Artisan::call('make:scoped-translation-file', ['class' => OrderHistory::class]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('loadTranslationsFrom', Artisan::output());
        $this->assertSame([], Storage::disk('translations')->allFiles());
    }

    /** @return array<string, array{array<string, string>}> */
    public static function invalidArguments(): array
    {
        return [
            'unknown prefix' => [['--scope' => 'Unknown']],
            'abstract class' => [['class' => Page::class]],
            'unrelated class' => [['class' => ShopServiceProvider::class]],
            'path as locale' => [['class' => OrderHistory::class, '--locale' => '../outside']],
        ];
    }

    /** @param array<string, string> $arguments */
    #[DataProvider('invalidArguments')]
    public function test_invalid_arguments_are_rejected_before_writing_files(array $arguments): void
    {
        $status = Artisan::call('make:scoped-translation-file', $arguments);

        $this->assertSame(Command::INVALID, $status);
        $this->assertSame([], Storage::disk('translations')->allFiles());
    }
}
