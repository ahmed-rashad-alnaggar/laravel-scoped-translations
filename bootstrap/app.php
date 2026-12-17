<?php

use Illuminate\Foundation\Application;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([\Alnaggar\Laravel\ScopedTranslations\ScopedTranslationsServiceProvider::class])
    ->withExceptions()
    ->create()
    ->useAppPath(dirname(__DIR__).'/src');
