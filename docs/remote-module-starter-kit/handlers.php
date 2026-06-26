<?php

require_once __DIR__.'/RemoteModuleSignature.php';
require_once __DIR__.'/RemoteModuleClient.php';

function handleLaunch(array $query, string $moduleKey, string $launchSecret, ?RemoteModuleClient $central = null): array
{
    $signature = new RemoteModuleSignature($launchSecret);
    if (! $signature->verifyLaunch($query) || ($query['module_key'] ?? '') !== $moduleKey) {
        throw new RuntimeException('Invalid or expired launch context.');
    }

    if ($central !== null) {
        $verification = $central->verifyLaunch($query);
        if (($verification['valid'] ?? false) !== true) {
            throw new RuntimeException('Central rejected launch context.');
        }
    }

    session_start();
    session_regenerate_id(true);
    $_SESSION['module_context'] = [
        'tenant_id' => (string) $query['tenant_id'],
        'tenant_module_id' => (string) $query['tenant_module_id'],
        'tenant_user_id' => (string) $query['tenant_user_id'],
        'tenant_user_role' => (string) $query['tenant_user_role'],
    ];

    return $_SESSION['module_context'];
}

function handleProvisioning(
    array $signedRequest,
    string $moduleKey,
    string $provisionSecret,
    RemoteModuleClient $central,
    callable $provisionTenantResources,
): array {
    $signature = new RemoteModuleSignature($provisionSecret);
    if (! $signature->verifyProvisioningRequest($signedRequest) || ($signedRequest['module_key'] ?? '') !== $moduleKey) {
        throw new RuntimeException('Invalid or expired provisioning request.');
    }

    try {
        $resources = $provisionTenantResources($signedRequest);
        $status = 'succeeded';
        $message = 'Remote DB and storage ready.';
    } catch (Throwable $exception) {
        $resources = ['database_ref' => '', 'storage_ref' => ''];
        $status = 'failed';
        $message = mb_substr($exception->getMessage(), 0, 500);
    }

    $callback = $signature->signProvisioningCallback([
        'tenant_id' => $signedRequest['tenant_id'],
        'tenant_module_id' => $signedRequest['tenant_module_id'],
        'module_key' => $moduleKey,
        'operation_id' => $signedRequest['operation_id'],
        'status' => $status,
        'message' => $message,
        'remote_database_ref' => (string) ($resources['database_ref'] ?? ''),
        'remote_storage_ref' => (string) ($resources['storage_ref'] ?? ''),
        'expires' => time() + 300,
    ]);

    return $central->provisioningCallback($callback);
}

function sendHealth(RemoteModuleClient $central, string $moduleKey, string $provisionSecret, string $status, string $message = ''): array
{
    if (! in_array($status, ['healthy', 'degraded', 'down'], true)) {
        throw new InvalidArgumentException('Unsupported health status.');
    }

    $signature = new RemoteModuleSignature($provisionSecret);

    return $central->healthCallback($signature->signHealth([
        'module_key' => $moduleKey,
        'status' => $status,
        'message' => mb_substr($message, 0, 500),
        'checked_at' => gmdate('c'),
        'expires' => time() + 300,
    ]));
}
