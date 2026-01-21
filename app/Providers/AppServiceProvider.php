<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Models\User;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Service;

use App\Observers\ActivityObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        User::observe(ActivityObserver::class);
        Client::observe(ActivityObserver::class);
        Invoice::observe(ActivityObserver::class);
        Service::observe(ActivityObserver::class);

    }
}
