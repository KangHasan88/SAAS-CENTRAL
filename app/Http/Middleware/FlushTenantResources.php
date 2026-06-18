<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantDatabaseManager;
use App\Tenancy\TenantStorageManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FlushTenantResources
{
    public function __construct(
        private readonly TenantDatabaseManager $databases,
        private readonly TenantStorageManager $storage,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } finally {
            $this->storage->forget();
            $this->databases->disconnect();
        }
    }
}
