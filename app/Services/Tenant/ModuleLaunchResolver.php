<?php

namespace App\Services\Tenant;

use App\Models\Central\TenantModule;
use App\Models\Central\TenantUser;

class ModuleLaunchResolver
{
    public function __construct(private readonly RemoteModuleLaunchSigner $signer) {}

    public function url(TenantModule $assignment, ?TenantUser $tenantUser = null): string
    {
        return route('tenant.modules.launch', $assignment->module);
    }

    public function remoteUrl(TenantModule $assignment, ?TenantUser $tenantUser = null): string
    {
        $module = $assignment->module;

        abort_unless($module->isRemote(), 404);

        $launchUrl = $module->launchUrl();

        abort_if($launchUrl === null, 503, 'Remote module launch URL is not configured.');

        return $launchUrl.'?'.$this->signer->signedQuery($assignment, $tenantUser);
    }

    public function label(TenantModule $assignment): string
    {
        return $assignment->module->isRemote() ? 'Buka remote module' : 'Buka modul';
    }

}
