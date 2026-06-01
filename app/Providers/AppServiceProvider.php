<?php

namespace App\Providers;

use App\Services\Gemini;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Resolve Gemini from config — the bare constructor defaults to a null
        // key, so jobs/controllers must inject this binding, not a raw instance.
        $this->app->singleton(Gemini::class, fn () => Gemini::make());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
