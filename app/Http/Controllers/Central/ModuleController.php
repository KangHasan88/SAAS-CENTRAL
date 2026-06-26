<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Services\Central\AuditLogger;
use App\Services\Central\ModuleManifestValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'availability' => ['nullable', Rule::in(['available', 'unavailable'])],
            'deployment' => ['nullable', Rule::in(['embedded', 'remote'])],
            'health' => ['nullable', Rule::in(['healthy', 'degraded', 'down', 'unknown'])],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $escapedSearch = addcslashes($search, '%_\\');

        return view('central.modules.index', [
            'modules' => Module::query()
                ->withCount('tenantAssignments')
                ->when($search !== '', function ($query) use ($escapedSearch): void {
                    $query->where(function ($query) use ($escapedSearch): void {
                        $query->where('name', 'like', "%{$escapedSearch}%")
                            ->orWhere('key', 'like', "%{$escapedSearch}%")
                            ->orWhere('description', 'like', "%{$escapedSearch}%");
                    });
                })
                ->when(($filters['availability'] ?? null) === 'available', fn ($query) => $query->where('is_available', true))
                ->when(($filters['availability'] ?? null) === 'unavailable', fn ($query) => $query->where('is_available', false))
                ->when(($filters['deployment'] ?? null) === 'embedded', fn ($query) => $query->where('deployment_mode', 'embedded'))
                ->when(($filters['deployment'] ?? null) === 'remote', fn ($query) => $query->where('deployment_mode', 'remote'))
                ->when(($filters['health'] ?? null) === 'unknown', fn ($query) => $query->where('deployment_mode', 'remote')->whereNull('remote_health_status'))
                ->when(in_array($filters['health'] ?? null, ['healthy', 'degraded', 'down'], true), fn ($query) => $query->where('deployment_mode', 'remote')->where('remote_health_status', $filters['health']))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'filters' => [
                'q' => $search,
                'availability' => $filters['availability'] ?? '',
                'deployment' => $filters['deployment'] ?? '',
                'health' => $filters['health'] ?? '',
            ],
        ]);
    }

    public function create(): View
    {
        return view('central.modules.create');
    }

    public function store(Request $request, AuditLogger $audit, ModuleManifestValidator $manifestValidator): RedirectResponse
    {
        $this->normalizeRupiahFields($request, ['default_price_idr']);

        $validated = $request->validate([
            'key' => ['required', 'lowercase', 'alpha_dash:ascii', 'max:80', Rule::unique('modules', 'key')],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'deployment_mode' => ['required', Rule::in(['embedded', 'remote'])],
            'remote_base_url' => ['nullable', 'required_if:deployment_mode,remote', 'url:http,https', 'max:255'],
            'remote_health_path' => ['nullable', 'string', 'max:120', 'regex:/^\/[A-Za-z0-9_\-\/.]*$/'],
            'remote_launch_path' => ['nullable', 'string', 'max:120', 'regex:/^\/[A-Za-z0-9_\-\/.]*$/'],
            'manifest_json' => ['nullable', 'json'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'pricing_model' => ['nullable', Rule::in(['flat', 'free', 'usage', 'custom'])],
            'default_price_idr' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'default_price_currency' => ['nullable', 'string', 'size:3'],
            'pricing_notes' => ['nullable', 'string', 'max:1000'],
            'is_available' => ['boolean'],
        ]);
        $manifest = $manifestValidator->normalize($this->decodeManifest($validated['manifest_json'] ?? null));
        unset($validated['manifest_json']);
        $payload = $this->modulePayload($validated, $manifest, $request->boolean('is_available'));

        DB::transaction(function () use ($payload, $audit): void {
            $module = Module::query()->create($payload);

            $audit->record(
                'central.module.created',
                $module,
                newValues: $module->only(['key', 'name', 'description', 'deployment_mode', 'remote_base_url', 'remote_health_path', 'remote_launch_path', 'is_available', 'sort_order', 'pricing_model', 'default_price_cents', 'default_price_currency', 'pricing_notes']),
            );
        });

        return redirect()->route('central.modules.index')
            ->with('status', 'Modul berhasil ditambahkan ke registry.');
    }

    public function edit(Module $module): View
    {
        return view('central.modules.edit', ['module' => $module]);
    }

    public function update(Request $request, Module $module, AuditLogger $audit, ModuleManifestValidator $manifestValidator): RedirectResponse
    {
        $this->normalizeRupiahFields($request, ['default_price_idr']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'deployment_mode' => ['required', Rule::in(['embedded', 'remote'])],
            'remote_base_url' => ['nullable', 'required_if:deployment_mode,remote', 'url:http,https', 'max:255'],
            'remote_health_path' => ['nullable', 'string', 'max:120', 'regex:/^\/[A-Za-z0-9_\-\/.]*$/'],
            'remote_launch_path' => ['nullable', 'string', 'max:120', 'regex:/^\/[A-Za-z0-9_\-\/.]*$/'],
            'manifest_json' => ['nullable', 'json'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'pricing_model' => ['nullable', Rule::in(['flat', 'free', 'usage', 'custom'])],
            'default_price_idr' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'default_price_currency' => ['nullable', 'string', 'size:3'],
            'pricing_notes' => ['nullable', 'string', 'max:1000'],
            'is_available' => ['boolean'],
        ]);
        $manifest = $manifestValidator->normalize($this->decodeManifest($validated['manifest_json'] ?? null));
        unset($validated['manifest_json']);
        $payload = $this->modulePayload($validated, $manifest, $request->boolean('is_available'));

        DB::transaction(function () use ($payload, $module, $audit): void {
            $lockedModule = Module::query()->lockForUpdate()->findOrFail($module->getKey());
            $oldValues = $lockedModule->only(['name', 'description', 'deployment_mode', 'remote_base_url', 'remote_health_path', 'remote_launch_path', 'is_available', 'sort_order', 'pricing_model', 'default_price_cents', 'default_price_currency', 'pricing_notes']);

            $lockedModule->forceFill($payload)->save();

            $audit->record(
                'central.module.updated',
                $lockedModule,
                $oldValues,
                $lockedModule->only(['name', 'description', 'deployment_mode', 'remote_base_url', 'remote_health_path', 'remote_launch_path', 'is_available', 'sort_order', 'pricing_model', 'default_price_cents', 'default_price_currency', 'pricing_notes']),
            );
        });

        return redirect()->route('central.modules.index')
            ->with('status', 'Modul berhasil diperbarui.');
    }

    private function decodeManifest(?string $manifestJson): ?array
    {
        if (blank($manifestJson)) {
            return null;
        }

        $decoded = json_decode((string) $manifestJson, true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : null;
    }

    private function modulePayload(array $validated, ?array $manifest, bool $isAvailable): array
    {
        $remoteHealthPath = $validated['remote_health_path'] ?? '/health';
        $remoteLaunchPath = $validated['remote_launch_path'] ?? '/sso/launch';

        return [
            ...$validated,
            'remote_base_url' => $validated['deployment_mode'] === 'remote' ? rtrim((string) ($validated['remote_base_url'] ?? ''), '/') : null,
            'remote_health_path' => $remoteHealthPath ?: '/health',
            'remote_launch_path' => $remoteLaunchPath ?: '/sso/launch',
            'manifest' => $manifest,
            'pricing_model' => $validated['pricing_model'] ?? 'flat',
            'default_price_cents' => (int) ($validated['default_price_idr'] ?? 0) * 100,
            'default_price_currency' => strtoupper((string) ($validated['default_price_currency'] ?? 'IDR')),
            'is_available' => $isAvailable,
        ];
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
}
