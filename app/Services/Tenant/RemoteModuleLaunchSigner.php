<?php

namespace App\Services\Tenant;

use App\Models\Central\TenantModule;
use App\Models\Central\TenantUser;
use Illuminate\Support\Arr;
use App\Services\Central\RemoteModuleSecrets;

class RemoteModuleLaunchSigner
{
    public function __construct(private readonly RemoteModuleSecrets $secrets) {}

    public function signedQuery(TenantModule $assignment, ?TenantUser $tenantUser = null): string
    {
        $payload = [
            'tenant_id' => $assignment->tenant_id,
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $assignment->module->key,
            'tenant_user_id' => $tenantUser?->getKey(),
            'tenant_user_role' => $tenantUser?->role(),
            'expires' => now()->addSeconds($this->ttl())->getTimestamp(),
        ];

        return http_build_query($this->sign($payload));
    }

    public function sign(array $payload): array
    {
        $payload = $this->canonicalPayload($payload);
        $payload['signature'] = hash_hmac('sha256', http_build_query($payload), $this->secret());

        return $payload;
    }

    public function verify(array $payload): bool
    {
        $signature = (string) ($payload['signature'] ?? '');

        if ($signature === '') {
            return false;
        }

        $payload = $this->canonicalPayload(Arr::except($payload, ['signature']));

        if ((int) $payload['expires'] < now()->getTimestamp()) {
            return false;
        }

        $expected = hash_hmac('sha256', http_build_query($payload), $this->secret());

        return hash_equals($expected, $signature);
    }

    private function canonicalPayload(array $payload): array
    {
        return [
            'tenant_id' => (string) ($payload['tenant_id'] ?? ''),
            'tenant_module_id' => (string) ($payload['tenant_module_id'] ?? ''),
            'module_key' => (string) ($payload['module_key'] ?? ''),
            'tenant_user_id' => (string) ($payload['tenant_user_id'] ?? ''),
            'tenant_user_role' => (string) ($payload['tenant_user_role'] ?? ''),
            'expires' => (int) ($payload['expires'] ?? 0),
        ];
    }

    private function ttl(): int
    {
        return (int) config('modules.remote_launch_ttl_seconds', 120);
    }

    private function secret(): string
    {
        return $this->secrets->launch();
    }
}
