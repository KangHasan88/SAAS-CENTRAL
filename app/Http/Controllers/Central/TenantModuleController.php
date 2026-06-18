<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Services\Central\TenantModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TenantModuleController extends Controller
{
    public function update(
        Request $request,
        Tenant $tenant,
        Module $module,
        TenantModuleManager $manager,
    ): RedirectResponse {
        $validated = $request->validate(['enabled' => ['required', 'boolean']]);
        $manager->setEnabled($tenant, $module, $validated['enabled']);

        return back()->with('status', $validated['enabled'] ? 'Modul diaktifkan.' : 'Modul dinonaktifkan.');
    }

    public function settings(
        Request $request,
        Tenant $tenant,
        Module $module,
        TenantModuleManager $manager,
    ): RedirectResponse {
        $validated = $request->validate([
            'settings_json' => ['nullable', 'json'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $settings = [];
        if (($validated['settings_json'] ?? null) !== null && trim((string) $validated['settings_json']) !== '') {
            $settings = json_decode((string) $validated['settings_json'], true, flags: JSON_THROW_ON_ERROR);

            if (! is_array($settings) || array_is_list($settings)) {
                throw ValidationException::withMessages([
                    'settings_json' => 'Settings wajib berupa JSON object.',
                ]);
            }
        }

        $manager->updateSettings($tenant, $module, $settings, $validated['expires_at'] ?? null);

        return back()->with('status', 'Settings modul tenant berhasil diperbarui.');
    }
}
