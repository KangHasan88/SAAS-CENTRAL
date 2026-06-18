<?php

namespace App\Providers;

use App\Tenancy\TenantContext;
use App\Tenancy\TenantDatabaseManager;
use App\Tenancy\TenantStorageManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(TenantDatabaseManager::class);
        $this->app->scoped(TenantStorageManager::class);
    }

    public function boot(): void
    {
        //
    }
}
