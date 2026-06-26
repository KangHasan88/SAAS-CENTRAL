<?php

namespace App\Services\Central;

use App\Models\Central\TenantModule;
use Illuminate\Support\Arr;

class RemoteModuleProvisioningSigner
{
    public function __construct(private readonly RemoteModuleSecrets $secrets) {}

    public function signedPayload(TenantModule $assignment, string $operationId): array
    {
        return $this->sign([
            'tenant_id' => $assignment->tenant_id,
            'tenant_module_id' => $assignment->getKey(),
            'module_key' => $assignment->module->key,
            'operation_id' => $operationId,
            'expires' => now()->addSeconds($this->ttl())->getTimestamp(),
        ]);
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

    public function signCallback(array $payload): array
    {
        $payload = $this->canonicalCallbackPayload($payload);
        $payload['signature'] = hash_hmac('sha256', http_build_query($payload), $this->secret());

        return $payload;
    }

    public function verifyCallback(array $payload): bool
    {
        $signature = (string) ($payload['signature'] ?? '');

        if ($signature === '') {
            return false;
        }

        $payload = $this->canonicalCallbackPayload(Arr::except($payload, ['signature']));

        if ((int) $payload['expires'] < now()->getTimestamp()) {
            return false;
        }

        $expected = hash_hmac('sha256', http_build_query($payload), $this->secret());

        return hash_equals($expected, $signature);
    }

    public function signHealth(array $payload): array
    {
        $payload = $this->canonicalHealthPayload($payload);
        $payload['signature'] = hash_hmac('sha256', http_build_query($payload), $this->secret());

        return $payload;
    }

    public function verifyHealth(array $payload): bool
    {
        $signature = (string) ($payload['signature'] ?? '');

        if ($signature === '') {
            return false;
        }

        $payload = $this->canonicalHealthPayload(Arr::except($payload, ['signature']));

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
            'operation_id' => (string) ($payload['operation_id'] ?? ''),
            'expires' => (int) ($payload['expires'] ?? 0),
        ];
    }

    private function canonicalCallbackPayload(array $payload): array
    {
        return [
            'tenant_id' => (string) ($payload['tenant_id'] ?? ''),
            'tenant_module_id' => (string) ($payload['tenant_module_id'] ?? ''),
            'module_key' => (string) ($payload['module_key'] ?? ''),
            'operation_id' => (string) ($payload['operation_id'] ?? ''),
            'status' => (string) ($payload['status'] ?? ''),
            'message' => (string) ($payload['message'] ?? ''),
            'remote_database_ref' => (string) ($payload['remote_database_ref'] ?? ''),
            'remote_storage_ref' => (string) ($payload['remote_storage_ref'] ?? ''),
            'expires' => (int) ($payload['expires'] ?? 0),
        ];
    }

    private function canonicalHealthPayload(array $payload): array
    {
        return [
            'module_key' => (string) ($payload['module_key'] ?? ''),
            'status' => (string) ($payload['status'] ?? ''),
            'message' => (string) ($payload['message'] ?? ''),
            'checked_at' => (string) ($payload['checked_at'] ?? ''),
            'expires' => (int) ($payload['expires'] ?? 0),
        ];
    }

    private function ttl(): int
    {
        return (int) config('modules.remote_provision_ttl_seconds', 300);
    }

    private function secret(): string
    {
        return $this->secrets->provision();
    }
}
