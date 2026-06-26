<?php

final class RemoteModuleSignature
{
    public function __construct(private readonly string $secret) {}

    public function verifyLaunch(array $payload): bool
    {
        return $this->verify($payload, [
            'tenant_id',
            'tenant_module_id',
            'module_key',
            'tenant_user_id',
            'tenant_user_role',
            'expires',
        ]);
    }

    public function signProvisioningCallback(array $payload): array
    {
        return $this->sign($payload, [
            'tenant_id',
            'tenant_module_id',
            'module_key',
            'operation_id',
            'status',
            'message',
            'remote_database_ref',
            'remote_storage_ref',
            'expires',
        ]);
    }

    public function verifyProvisioningRequest(array $payload): bool
    {
        return $this->verify($payload, [
            'tenant_id',
            'tenant_module_id',
            'module_key',
            'operation_id',
            'expires',
        ]);
    }

    public function signHealth(array $payload): array
    {
        return $this->sign($payload, [
            'module_key',
            'status',
            'message',
            'checked_at',
            'expires',
        ]);
    }

    private function sign(array $payload, array $keys): array
    {
        $canonical = $this->canonical($payload, $keys);
        $canonical['signature'] = hash_hmac('sha256', http_build_query($canonical), $this->secret);

        return $canonical;
    }

    private function verify(array $payload, array $keys): bool
    {
        $signature = (string) ($payload['signature'] ?? '');

        if ($signature === '') {
            return false;
        }

        $canonical = $this->canonical($payload, $keys);

        if ((int) $canonical['expires'] < time()) {
            return false;
        }

        $expected = hash_hmac('sha256', http_build_query($canonical), $this->secret);

        return hash_equals($expected, $signature);
    }

    private function canonical(array $payload, array $keys): array
    {
        $canonical = [];

        foreach ($keys as $key) {
            $canonical[$key] = $key === 'expires'
                ? (int) ($payload[$key] ?? 0)
                : (string) ($payload[$key] ?? '');
        }

        return $canonical;
    }
}
