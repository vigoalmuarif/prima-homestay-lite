<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        // Force HTTPS in production
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Blade Component Aliases for main feature modules (only register if directory exists)
        $componentPaths = [
            'dashboard' => resource_path('views/components/main/dashboard'),
            'form' => resource_path('views/components/main/forms'),
            'profile' => resource_path('views/components/main/profile'),
            'tables' => resource_path('views/components/main/tables'),
        ];

        foreach ($componentPaths as $prefix => $path) {
            if (is_dir($path)) {
                Blade::anonymousComponentPath($path, $prefix);
            }
        }
    }
}