<?php

require __DIR__.'/RemoteModuleSignature.php';

$centralBaseUrl = rtrim((string) getenv('CENTRAL_BASE_URL'), '/');
$moduleKey = (string) getenv('MODULE_KEY');
$launchSecret = (string) getenv('MODULE_REMOTE_LAUNCH_SECRET');
$provisionSecret = (string) getenv('MODULE_REMOTE_PROVISION_SECRET');

function verifyLaunchRequest(array $query, string $moduleKey, string $secret): array
{
    $signature = new RemoteModuleSignature($secret);

    if (! $signature->verifyLaunch($query)) {
        http_response_code(403);
        exit('Invalid launch signature.');
    }

    if (($query['module_key'] ?? '') !== $moduleKey) {
        http_response_code(403);
        exit('Invalid module key.');
    }

    return [
        'tenant_id' => $query['tenant_id'],
        'tenant_module_id' => $query['tenant_module_id'],
        'tenant_user_id' => $query['tenant_user_id'],
        'tenant_user_role' => $query['tenant_user_role'],
    ];
}

function buildProvisioningCallback(array $provisionPayload, string $secret): array
{
    $signature = new RemoteModuleSignature($secret);

    return $signature->signProvisioningCallback([
        'tenant_id' => $provisionPayload['tenant_id'],
        'tenant_module_id' => $provisionPayload['tenant_module_id'],
        'module_key' => $provisionPayload['module_key'],
        'operation_id' => $provisionPayload['operation_id'],
        'status' => 'succeeded',
        'message' => 'Remote DB and storage ready.',
        'remote_database_ref' => 'tenant_'.$provisionPayload['tenant_module_id'],
        'remote_storage_ref' => 'module/'.$provisionPayload['tenant_module_id'],
        'expires' => time() + 300,
    ]);
}

function buildHealthCallback(string $moduleKey, string $secret): array
{
    $signature = new RemoteModuleSignature($secret);

    return $signature->signHealth([
        'module_key' => $moduleKey,
        'status' => 'healthy',
        'message' => 'ok',
        'checked_at' => gmdate('c'),
        'expires' => time() + 300,
    ]);
}

// Example:
// $sessionContext = verifyLaunchRequest($_GET, $moduleKey, $launchSecret);
// $callbackPayload = buildProvisioningCallback($provisionPayloadFromCentral, $provisionSecret);
// POST $callbackPayload as JSON to "{$centralBaseUrl}/module-provisioning/callback".
// POST buildHealthCallback($moduleKey, $provisionSecret) as JSON to "{$centralBaseUrl}/module-health/callback".
