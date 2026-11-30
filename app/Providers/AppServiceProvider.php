<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Markup pagination sederhana; gayanya ada di layouts/app.blade.php
        Paginator::useBootstrapFour();
    }
}
