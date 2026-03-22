<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class PerformanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Prevent lazy loading in non-production (helps catch N+1 during development)
        Model::preventLazyLoading(!app()->isProduction());

        // Prevent silently discarding attributes (catches bugs early)
        Model::preventSilentlyDiscardingAttributes(!app()->isProduction());
    }

    public function register(): void
    {
        //
    }
}
