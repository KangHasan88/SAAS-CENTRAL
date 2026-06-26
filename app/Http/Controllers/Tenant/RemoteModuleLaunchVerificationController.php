<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\TenantUser;
use App\Services\Central\AuditLogger;
use App\Services\Tenant\RemoteModuleLaunchSigner;
use App\Services\Tenant\TenantModuleEntitlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RemoteModuleLaunchVerificationController extends Controller
{
    public function __invoke(
        Request $request,
        RemoteModuleLaunchSigner $signer,
        TenantModuleEntitlement $entitlement,
        AuditLogger $audit,
    ): JsonResponse
    {
        $payload = $request->validate([
            'tenant_id' => ['required', 'uuid'],
            'tenant_module_id' => ['required', 'integer'],
            'module_key' => ['required', 'string', 'max:80'],
            'tenant_user_id' => ['nullable', 'uuid'],
            'tenant_user_role' => ['nullable', 'string', 'max:80'],
            'expires' => ['required', 'integer'],
            'signature' => ['required', 'string', 'size:64'],
        ]);

        if (! $signer->verify($payload)) {
            return response()->json(['valid' => false], 403);
        }

        $assignment = $entitlement->findReadyRemoteAssignment($payload);

        if ($assignment === null || ! $assignment->tenant?->isActive()) {
            return response()->json(['valid' => false], 403);
        }

        $tenantUserId = $payload['tenant_user_id'] ?? null;
        $tenantUserRole = $payload['tenant_user_role'] ?? null;

        if ($tenantUserId !== null) {
            $tenantUser = TenantUser::query()
                ->whereKey($tenantUserId)
                ->where('tenant_id', $assignment->tenant_id)
                ->first();

            if (
                ! $tenantUser instanceof TenantUser
                || ! $tenantUser->isActive()
                || ($tenantUserRole !== null && $tenantUser->role() !== $tenantUserRole)
            ) {
                return response()->json(['valid' => false], 403);
            }
        }

        $audit->record(
            'tenant.remote_module.verified',
            $assignment,
            newValues: [
                'module_key' => $assignment->module->key,
                'module_name' => $assignment->module->name,
                'tenant_user_id' => $tenantUserId,
                'tenant_user_role' => $tenantUserRole,
                'expires' => (int) $payload['expires'],
            ],
            tenant: $assignment->tenant,
        );

        return response()->json([
            'valid' => true,
            'tenant_id' => $assignment->tenant_id,
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $assignment->module->key,
            'tenant_user_id' => $tenantUserId,
            'tenant_user_role' => $tenantUserRole,
            'expires' => (int) $payload['expires'],
        ]);
    }
}
