<?php

namespace App\Providers;

use App\Models\School;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Schema::defaultStringLength(191); // older MySQL and MariaDB index limit
        Paginator::defaultView('partials.pager');
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        View::composer('layouts.console', fn ($view) => $view->with([
            'menuSchools' => School::orderBy('name')->get(['id', 'name', 'state', 'checked_at']),
        ]));
    }
}
