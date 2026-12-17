# Laravel Scoped Translations

![I Stand With Palestine Badge](https://raw.githubusercontent.com/ahmed-rashad-alnaggar/laravel-scoped-translations/main/arts/PalestineBadge.svg)

![I Stand With Palestine Banner](https://raw.githubusercontent.com/ahmed-rashad-alnaggar/laravel-scoped-translations/main/arts/PalestineBanner.svg)

[![Latest Stable Version](https://img.shields.io/packagist/v/alnaggar/laravel-scoped-translations)](https://packagist.org/packages/alnaggar/laravel-scoped-translations)
[![Total Downloads](https://img.shields.io/packagist/dt/alnaggar/laravel-scoped-translations)](https://packagist.org/packages/alnaggar/laravel-scoped-translations)
[![License](https://img.shields.io/packagist/l/alnaggar/laravel-scoped-translations)](https://packagist.org/packages/alnaggar/laravel-scoped-translations)

As a Laravel application grows, it can be hard to find the translations for a particular page or component. Laravel Scoped Translations organizes language files around the classes that use them. Each class uses its name and namespace to locate its own file, so you can use short keys like `title` without repeating the file path.

For example, `App\Pages\OrderHistory` maps to `lang/{locale}/pages/order-history.php`. You can write `OrderHistory::trans('title')` instead of `__('pages/order-history.title')`. Register a **scope** to use the same convention for a module or package with its own namespace.

## Requirements

- PHP ^8.3
- Laravel ^13.0

## Installation

```bash
composer require alnaggar/laravel-scoped-translations
```

## Usage

Add the trait to a class. The default scope maps `App\` to Laravel's application language files.

```php
namespace App\Pages;

use Alnaggar\Laravel\ScopedTranslations\HasScopedTranslations;

class OrderHistory
{
    use HasScopedTranslations;
}
```

Each namespace segment after the registered prefix becomes a kebab-case directory, and the class name becomes the kebab-case filename. For `App\Pages\OrderHistory`, create `lang/en/pages/order-history.php` in your application.

```php
return [
    'title' => 'Orders for :name',
    'items' => 'One order|:count orders',
    'actions' => [
        'cancel' => 'Cancel order',
    ],
];
```

```php
use App\Pages\OrderHistory;

OrderHistory::trans('title', ['name' => 'Sam']);     // Orders for Sam
OrderHistory::transChoice('items', 3);               // 3 orders
OrderHistory::trans('actions.cancel', locale: 'en'); // Cancel order
OrderHistory::trans('actions');                      // ['cancel' => 'Cancel order']
OrderHistory::getTranslationKey('title');            // *::pages/order-history.title
```

Both translation methods accept a final `locale` argument. Laravel handles replacements, fallback locales and missing lines as usual.

> [!WARNING]
> Calling `getTranslationKey()`, `trans()`, or `transChoice()` on class with no matching scope throws a `LogicException`.

### Package translations

Register your package's translation files and scope in your service provider's `register()` method.

```php
use Alnaggar\Laravel\ScopedTranslations\TranslationScopeRegistry;

public function register(): void
{
    $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'shop');

    $this->callAfterResolving(TranslationScopeRegistry::class, static function (TranslationScopeRegistry $registry): void {
        $registry->register('Acme\\Shop', 'shop');
    });
}
```

For `Acme\Shop\Pages\OrderHistory`, put the English translations in your package's `resources/lang/en/pages/order-history.php`. Calling `OrderHistory::trans('title')` looks up `shop::pages/order-history.title`.

The longest matching prefix wins. Registering the same prefix again replaces its mapping. Omit the second argument to use the application's language files.

### Generating translation files

Run `php artisan make:scoped-translation-file` to search by class name or namespace and choose a locale. You can also pass a class name or generate every missing file for a registered PHP namespace prefix.

The picker and `--scope` use classes PHP has already loaded and Composer's class maps. Run `composer dump-autoload -o` after adding or moving classes so discovery can find them. Passing a class name directly uses normal autoloading.

```bash
php artisan make:scoped-translation-file 'App\Pages\OrderHistory'
php artisan make:scoped-translation-file --scope=App --locale=fr
php artisan make:scoped-translation-file --scope='Acme\Shop' --locale=en
```

The command creates an empty PHP translation array for each concrete class that uses or inherits `HasScopedTranslations`. It defaults to the application's fallback locale and leaves existing files untouched.

For a package, files go into the directory registered with `loadTranslationsFrom()`. Generating a parent scope skips classes that belong to a more specific scope.

Discovery may autoload mapped classes in the selected scopes. PHP executes any top-level code in those files, so run the command only in trusted projects.

## Testing

The PHPUnit suite uses a small Laravel application and needs no external services.

```bash
composer install
composer test
```

### Local development with Sail and Boost

From a fresh checkout on Linux, macOS or WSL, use Docker to install the dependencies, including Sail.

```bash
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 install
vendor/bin/sail up -d --wait
vendor/bin/sail artisan boost:install --no-interaction # Optional
vendor/bin/sail composer test
vendor/bin/sail stop
```

## Contributing

If you find any issues or have suggestions for improvements, feel free to open an issue or submit a pull request on the GitHub repository.

## Credits

- Palestine banner and badge by [Safouene1](https://github.com/Safouene1/support-palestine-banner).

## License

**Laravel Scoped Translations** is open-sourced software licensed under the [MIT license](LICENSE).
