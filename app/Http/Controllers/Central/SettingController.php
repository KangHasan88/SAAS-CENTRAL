<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralSetting;
use App\Services\Central\AuditLogger;
use App\Services\Central\CentralSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __invoke(CentralSettings $settings): View
    {
        return view('central.settings.index', [
            'settings' => $settings->billing(),
        ]);
    }

    public function update(Request $request, CentralSettings $settings, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'legal_entity.name' => ['required', 'string', 'max:150'],
            'legal_entity.tax_id' => ['nullable', 'string', 'max:80'],
            'legal_entity.address' => ['nullable', 'string', 'max:500'],
            'tax.enabled' => ['nullable', 'boolean'],
            'tax.label' => ['required', 'string', 'max:30'],
            'tax.rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'invoice.prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/'],
            'invoice.due_days' => ['required', 'integer', 'min:0', 'max:365'],
            'invoice.notes' => ['nullable', 'string', 'max:1000'],
            'bank_account.bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account.account_number' => ['nullable', 'string', 'max:100'],
            'bank_account.account_name' => ['nullable', 'string', 'max:150'],
            'platform.base_domain' => ['required', 'string', 'max:120'],
            'platform.tenant_domain_pattern' => ['required', 'string', 'max:160', 'regex:/\{tenant\}/'],
        ]);

        $oldValues = $settings->billing();
        $newValues = [
            'legal_entity' => [
                'name' => $validated['legal_entity']['name'],
                'tax_id' => $validated['legal_entity']['tax_id'] ?: '-',
                'address' => $validated['legal_entity']['address'] ?: '-',
            ],
            'tax' => [
                'enabled' => (bool) data_get($validated, 'tax.enabled', false),
                'label' => $validated['tax']['label'],
                'rate' => round(((float) $validated['tax']['rate_percent']) / 100, 4),
            ],
            'invoice' => [
                'prefix' => strtoupper($validated['invoice']['prefix']),
                'due_days' => (int) $validated['invoice']['due_days'],
                'notes' => $validated['invoice']['notes'] ?: null,
            ],
            'bank_account' => [
                'bank_name' => $validated['bank_account']['bank_name'] ?: '-',
                'account_number' => $validated['bank_account']['account_number'] ?: '-',
                'account_name' => $validated['bank_account']['account_name'] ?: '-',
            ],
            'platform' => [
                'base_domain' => $validated['platform']['base_domain'],
                'tenant_domain_pattern' => $validated['platform']['tenant_domain_pattern'],
            ],
        ];

        $updated = $settings->updateBilling($newValues);
        $setting = CentralSetting::query()->where('key', 'billing')->firstOrFail();

        $audit->record(
            'central.settings.billing_updated',
            $setting,
            oldValues: $oldValues,
            newValues: $updated,
        );

        return redirect()->route('central.settings.index')
            ->with('status', 'Settings Central berhasil disimpan.');
    }
}
