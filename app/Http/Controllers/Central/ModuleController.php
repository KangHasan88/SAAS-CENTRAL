<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Services\Central\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(): View
    {
        return view('central.modules.index', [
            'modules' => Module::query()
                ->withCount('tenantAssignments')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('central.modules.create');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'alpha_dash:ascii', 'max:80', Rule::unique('modules', 'key')],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_available' => ['boolean'],
        ]);

        $module = Module::query()->create([
            ...$validated,
            'key' => str($validated['key'])->lower()->toString(),
            'is_available' => $request->boolean('is_available'),
        ]);

        $audit->record(
            'central.module.created',
            $module,
            newValues: $module->only(['key', 'name', 'description', 'is_available', 'sort_order']),
        );

        return redirect()->route('central.modules.index')
            ->with('status', 'Modul berhasil ditambahkan ke registry.');
    }

    public function edit(Module $module): View
    {
        return view('central.modules.edit', ['module' => $module]);
    }

    public function update(Request $request, Module $module, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_available' => ['boolean'],
        ]);

        $oldValues = $module->only(['name', 'description', 'is_available', 'sort_order']);

        $module->forceFill([
            ...$validated,
            'is_available' => $request->boolean('is_available'),
        ])->save();

        $audit->record(
            'central.module.updated',
            $module,
            $oldValues,
            $module->only(['name', 'description', 'is_available', 'sort_order']),
        );

        return redirect()->route('central.modules.index')
            ->with('status', 'Modul berhasil diperbarui.');
    }
}
