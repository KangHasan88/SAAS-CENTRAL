<?php

use App\Modules\Definitions\DmsModule;
use App\Modules\Definitions\HrisModule;
use App\Modules\Definitions\KoperasiModule;

return [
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
