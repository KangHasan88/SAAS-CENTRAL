<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Services\Central\TenantModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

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

        return back()->with([
            'status' => $validated['enabled'] ? 'Modul berhasil diaktifkan.' : 'Modul berhasil dinonaktifkan.',
            'status_module_id' => $module->getKey(),
        ]);
    }

    public function settings(
        Request $request,
        Tenant $tenant,
        Module $module,
        TenantModuleManager $manager,
    ): RedirectResponse {
        $this->normalizeRupiahFields($request, [
            'negotiated_price_idr',
            'commissioning_price_idr',
            'monthly_price_idr',
        ]);

        $validator = Validator::make($request->all(), [
            'settings_json' => ['nullable', 'json'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'features' => ['nullable', 'array'],
            'features.*' => ['boolean'],
            '_features_present' => ['nullable', 'boolean'],
            'pricing_mode' => ['nullable', 'in:inherit,free,negotiated'],
            'negotiated_price_idr' => ['nullable', 'required_if:pricing_mode,negotiated', 'integer', 'min:0', 'max:9999999999'],
            'price_currency' => ['nullable', 'string', 'size:3'],
            'pricing_notes' => ['nullable', 'string', 'max:1000'],
            'commissioning_price_idr' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'monthly_price_idr' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'commissioning_billing_status' => ['nullable', 'in:pending,billed,paid,waived'],
            'monthly_billing_starts_on' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            return $this->redirectToTenant($request, $tenant, $module)
                ->withErrors($validator);
        }

        $validated = $validator->validated();
        $settings = [];
        if (($validated['settings_json'] ?? null) !== null && trim((string) $validated['settings_json']) !== '') {
            $settings = json_decode((string) $validated['settings_json'], true, flags: JSON_THROW_ON_ERROR);

            if ($settings === []) {
                $settings = [];
            } elseif (! is_array($settings) || array_is_list($settings)) {
                return $this->redirectToTenant($request, $tenant, $module)
                    ->withErrors(['settings_json' => 'Settings wajib berupa JSON object.']);
            }
        }

        if ($request->boolean('_features_present')) {
            $featureKeys = $module->featureKeys();
            $submittedFeatureKeys = array_keys($validated['features'] ?? []);
            $unknownKeys = array_diff($submittedFeatureKeys, $featureKeys);

            if ($unknownKeys !== []) {
                return $this->redirectToTenant($request, $tenant, $module)
                    ->withErrors(['features' => 'Feature tidak dikenal untuk modul ini.']);
            }

            $settings['features'] = array_fill_keys($featureKeys, false);

            foreach (Arr::only($validated['features'] ?? [], $featureKeys) as $key => $enabled) {
                $settings['features'][$key] = (bool) $enabled;
            }
        }

        $assignment = $manager->updateSettings($tenant, $module, $settings, $validated['expires_at'] ?? null);
        $assignment->forceFill([
            'pricing_mode' => $validated['pricing_mode'] ?? 'inherit',
            'negotiated_price_cents' => array_key_exists('negotiated_price_idr', $validated) && $validated['negotiated_price_idr'] !== null
                ? (int) $validated['negotiated_price_idr'] * 100
                : null,
            'price_currency' => strtoupper((string) ($validated['price_currency'] ?? 'IDR')),
            'pricing_notes' => $validated['pricing_notes'] ?? null,
            'commissioning_price_cents' => (int) ($validated['commissioning_price_idr'] ?? 0) * 100,
            'monthly_price_cents' => array_key_exists('monthly_price_idr', $validated) && $validated['monthly_price_idr'] !== null
                ? (int) $validated['monthly_price_idr'] * 100
                : null,
            'commissioning_billing_status' => $validated['commissioning_billing_status'] ?? 'pending',
            'monthly_billing_starts_on' => $validated['monthly_billing_starts_on'] ?? null,
        ])->save();

        return $this->redirectToTenant($request, $tenant, $module)->with([
            'status' => 'Pengaturan modul berhasil diperbarui.',
            'status_module_id' => $module->getKey(),
        ]);
    }

    private function normalizeRupiahFields(Request $request, array $fields): void
    {
        $normalized = [];

        foreach ($fields as $field) {
            if (! $request->has($field)) {
                continue;
            }

            $value = $request->input($field);
            $normalized[$field] = $value === null || $value === ''
                ? null
                : preg_replace('/\D+/', '', (string) $value);
        }

        if ($normalized !== []) {
            $request->merge($normalized);
        }
    }

    private function redirectToTenant(Request $request, Tenant $tenant, Module $module): RedirectResponse
    {
        return redirect()
            ->route('central.tenants.show', $tenant)
            ->withInput(array_merge($request->except(['_token', '_method']), [
                '_module_id' => $module->getKey(),
            ]));
    }
}
