<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantModuleProvisioningOperation;
use App\Services\Central\AuditLogger;
use App\Services\Central\CentralNotifier;
use App\Services\Central\RemoteModuleProvisioningSigner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RemoteModuleProvisioningCallbackController extends Controller
{
    public function __invoke(
        Request $request,
        RemoteModuleProvisioningSigner $signer,
        AuditLogger $audit,
        CentralNotifier $notifier,
    ): JsonResponse
    {
        $payload = $request->validate([
            'tenant_id' => ['required', 'uuid'],
            'tenant_module_id' => ['required', 'integer'],
            'module_key' => ['required', 'string', 'max:80'],
            'operation_id' => ['required', 'uuid'],
            'status' => ['required', Rule::in(['succeeded', 'failed'])],
            'message' => ['nullable', 'string', 'max:255'],
            'remote_database_ref' => ['nullable', 'string', 'max:255'],
            'remote_storage_ref' => ['nullable', 'string', 'max:255'],
            'expires' => ['required', 'integer'],
            'signature' => ['required', 'string', 'size:64'],
        ]);

        if (! $signer->verifyCallback($payload)) {
            return response()->json(['accepted' => false], 403);
        }

        $operation = TenantModuleProvisioningOperation::query()
            ->with(['tenantModule.tenant', 'tenantModule.module', 'tenantModule.databaseConnection', 'tenantModule.storage'])
            ->whereKey($payload['operation_id'])
            ->where('tenant_module_id', $payload['tenant_module_id'])
            ->first();

        $assignment = $operation?->tenantModule;

        if (
            ! $assignment instanceof TenantModule
            || $assignment->tenant_id !== $payload['tenant_id']
            || $assignment->module?->key !== $payload['module_key']
            || ! $assignment->module?->isRemote()
        ) {
            return response()->json(['accepted' => false], 403);
        }

        if ($operation->status !== 'pending_remote') {
            $isRetry = $operation->status === $payload['status'];

            return response()->json([
                'accepted' => $isRetry,
                'status' => $operation->status,
                'operation_id' => $payload['operation_id'],
                'message' => 'Remote provisioning operation already finalized.',
            ], $isRetry ? 200 : 409);
        }

        DB::transaction(function () use ($operation, $assignment, $payload, $audit, $notifier): void {
            $operation->forceFill([
                'status' => $payload['status'],
                'message' => $payload['message'] ?? ($payload['status'] === 'succeeded' ? 'Remote provisioning completed.' : 'Remote provisioning failed.'),
                'metadata' => [
                    ...($operation->metadata ?? []),
                    'callback' => [
                        'status' => $payload['status'],
                        'message' => $payload['message'] ?? null,
                        'remote_database_ref' => $payload['remote_database_ref'] ?? null,
                        'remote_storage_ref' => $payload['remote_storage_ref'] ?? null,
                        'received_at' => now()->toISOString(),
                    ],
                ],
                'finished_at' => now(),
            ])->save();

            if ($payload['status'] === 'succeeded') {
                $database = $assignment->databaseConnection()->firstOrFail();
                $database->forceFill([
                    'options' => [
                        ...$this->arrayValue($database->options),
                        'remote_database_ref' => $payload['remote_database_ref'] ?? null,
                        'provisioning_callback_at' => now()->toISOString(),
                    ],
                    'provisioned_at' => $database->provisioned_at ?? now(),
                    'last_migrated_at' => now(),
                ])->save();

                $storage = $assignment->storage()->firstOrFail();
                $storage->forceFill([
                    'status' => 'ready',
                    'configuration' => [
                        ...$this->arrayValue($storage->configuration),
                        'remote_storage_ref' => $payload['remote_storage_ref'] ?? null,
                        'provisioning_callback_at' => now()->toISOString(),
                    ],
                    'provisioned_at' => $storage->provisioned_at ?? now(),
                    'last_verified_at' => now(),
                ])->save();
            } else {
                $storage = $assignment->storage;

                if ($storage !== null) {
                    $storage->forceFill(['status' => 'failed'])->save();
                }
            }

            $audit->record(
                'central.remote_module.provisioning_callback',
                $operation,
                newValues: [
                    'tenant_module_id' => $assignment->getKey(),
                    'module_key' => $assignment->module->key,
                    'status' => $payload['status'],
                    'message' => $payload['message'] ?? null,
                    'remote_database_ref' => $payload['remote_database_ref'] ?? null,
                    'remote_storage_ref' => $payload['remote_storage_ref'] ?? null,
                ],
                tenant: $assignment->tenant,
            );

            if ($payload['status'] === 'failed') {
                $notifier->notify(
                    'provisioning',
                    'critical',
                    "Provisioning {$assignment->module->name} failed",
                    $payload['message'] ?? "Remote provisioning {$assignment->module->name} untuk {$assignment->tenant->name} gagal.",
                    tenant: $assignment->tenant,
                    notifiable: $operation,
                    actionLabel: 'Buka tenant',
                    actionUrl: route('central.tenants.show', $assignment->tenant),
                    payload: [
                        'module_key' => $assignment->module->key,
                        'operation_id' => $operation->getKey(),
                        'status' => $payload['status'],
                    ],
                );
            }
        });

        return response()->json([
            'accepted' => true,
            'status' => $payload['status'],
            'operation_id' => $payload['operation_id'],
        ]);
    }

    private function arrayValue(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
