<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('central.dashboard', [
            'tenantCount' => Tenant::query()->count(),
            'activeTenantCount' => Tenant::query()->where('status', 'active')->count(),
            'moduleCount' => Module::query()->where('is_available', true)->count(),
            'enabledModuleCount' => TenantModule::query()->where('is_enabled', true)->count(),
            'recentTenants' => Tenant::query()->latest()->limit(8)->get(),
        ]);
    }
}
