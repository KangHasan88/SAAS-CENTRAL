<?php

return [
    'local_storage_root' => env(
        'TENANT_STORAGE_ROOT',
        storage_path('app/tenants'),
    ),

    /*
    | Only platform-owned PDO options belong here. Never hydrate arbitrary PDO
    | attributes from tenant records or request data.
    */
    'database_options' => [
        'mysql' => [],
        'pgsql' => [],
    ],
];
