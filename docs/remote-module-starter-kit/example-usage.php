<?php

require __DIR__.'/handlers.php';

$centralBaseUrl = rtrim((string) getenv('CENTRAL_BASE_URL'), '/');
$moduleKey = (string) getenv('MODULE_KEY');
$launchSecret = (string) getenv('MODULE_REMOTE_LAUNCH_SECRET');
$provisionSecret = (string) getenv('MODULE_REMOTE_PROVISION_SECRET');
$central = new RemoteModuleClient($centralBaseUrl);

// Example:
// $sessionContext = handleLaunch($_GET, $moduleKey, $launchSecret, $central);
// $provisioningResult = handleProvisioning(
//     $provisionPayloadFromCentral,
//     $moduleKey,
//     $provisionSecret,
//     $central,
//     fn (array $payload) => [
//         'database_ref' => 'tenant_'.$payload['tenant_module_id'],
//         'storage_ref' => 'module/'.$payload['tenant_module_id'],
//     ],
// );
// $healthResult = sendHealth($central, $moduleKey, $provisionSecret, 'healthy', 'ok');
