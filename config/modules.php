<?php

use App\Modules\Definitions\DmsModule;
use App\Modules\Definitions\HrisModule;
use App\Modules\Definitions\KoperasiModule;

return [
    /*
    |--------------------------------------------------------------------------
    | Remote module launch signing
    |--------------------------------------------------------------------------
    |
    | Remote modules receive short-lived signed contexts from Central.
    | Development may fall back to APP_KEY, but production should set
    | dedicated remote launch/provision secrets and rotate them deliberately.
    */
    'remote_launch_ttl_seconds' => env('MODULE_REMOTE_LAUNCH_TTL', 120),
    'remote_launch_secret' => env('MODULE_REMOTE_LAUNCH_SECRET'),
    'remote_provision_ttl_seconds' => env('MODULE_REMOTE_PROVISION_TTL', 300),
    'remote_provision_secret' => env('MODULE_REMOTE_PROVISION_SECRET'),

    /*
    | These definitions are optional code contracts for modules that already
    | have local behavior. The central modules table remains the source of
    | truth, so new modules can be registered without adding a class first.
    */
    'definitions' => [
        HrisModule::class,
        DmsModule::class,
        KoperasiModule::class,
    ],
];
