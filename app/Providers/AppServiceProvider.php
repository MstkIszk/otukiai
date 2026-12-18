<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
public function boot(): void
    {
        $basePath = rtrim(request()->getBasePath(), '/');

        Livewire::setScriptRoute(function ($handle) use ($basePath) {
            return Route::get($basePath . '/livewire/livewire.js', $handle);
        });

        Livewire::setUpdateRoute(function ($handle) use ($basePath) {
            return Route::post($basePath . '/livewire/update', $handle);
        });
    }
}
