<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Services\Central\AuditLogger;
use App\Services\Central\CentralNotifier;
use App\Services\Central\RemoteModuleProvisioningSigner;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RemoteModuleHealthCallbackController extends Controller
{
    public function __invoke(
        Request $request,
        RemoteModuleProvisioningSigner $signer,
        AuditLogger $audit,
        CentralNotifier $notifier,
    ): JsonResponse
    {
        $payload = $request->validate([
            'module_key' => ['required', 'string', 'max:80'],
            'status' => ['required', Rule::in(['healthy', 'degraded', 'down'])],
            'message' => ['nullable', 'string', 'max:255'],
            'checked_at' => ['required', 'date'],
            'expires' => ['required', 'integer'],
            'signature' => ['required', 'string', 'size:64'],
        ]);

        if (! $signer->verifyHealth($payload)) {
            return response()->json(['accepted' => false], 403);
        }

        $module = Module::query()
            ->where('key', $payload['module_key'])
            ->where('deployment_mode', 'remote')
            ->first();

        if ($module === null) {
            return response()->json(['accepted' => false], 404);
        }

        $checkedAt = Carbon::parse($payload['checked_at']);

        if ($module->remote_health_checked_at !== null && $checkedAt->lte($module->remote_health_checked_at)) {
            return response()->json([
                'accepted' => true,
                'stale' => true,
                'module_key' => $module->key,
                'status' => $module->remote_health_status,
                'message' => 'Health callback is older than the latest registry status.',
            ]);
        }

        $oldValues = $module->only(['remote_health_status', 'remote_health_message', 'remote_health_checked_at']);

        $module->forceFill([
            'remote_health_status' => $payload['status'],
            'remote_health_message' => $payload['message'] ?? null,
            'remote_health_checked_at' => $checkedAt,
        ])->save();

        $audit->record(
            'central.remote_module.health_callback',
            $module,
            $oldValues,
            $module->only(['remote_health_status', 'remote_health_message', 'remote_health_checked_at']),
        );

        if (in_array($payload['status'], ['degraded', 'down'], true)) {
            $notifier->notify(
                'remote_health',
                $payload['status'] === 'down' ? 'critical' : 'warning',
                "Remote module {$module->name} {$payload['status']}",
                $payload['message'] ?? "Remote module {$module->name} melaporkan status {$payload['status']}.",
                notifiable: $module,
                actionLabel: 'Buka registry modul',
                actionUrl: route('central.modules.index', ['q' => $module->key]),
                payload: [
                    'module_key' => $module->key,
                    'status' => $payload['status'],
                    'checked_at' => $checkedAt->toISOString(),
                ],
            );
        }

        return response()->json([
            'accepted' => true,
            'module_key' => $module->key,
            'status' => $module->remote_health_status,
        ]);
    }
}
