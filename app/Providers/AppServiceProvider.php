<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Behind a proxy / load balancer, force HTTPS URLs in production so
        // Storage::url() and asset() never emit http:// links on an https site.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
