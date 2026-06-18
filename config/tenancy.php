<?php

return [
    'local_storage_root' => env(
        'TENANT_STORAGE_ROOT',
        storage_path('app/tenants'),
    ),

    'local_database_root' => env(
        'TENANT_DATABASE_ROOT',
        database_path('tenants'),
    ),

    'allow_sqlite_tenant_databases' => env('TENANT_SQLITE_DATABASES', env('APP_ENV') !== 'production'),

    /*
    | Only platform-owned PDO options belong here. Never hydrate arbitrary PDO
    | attributes from tenant records or request data.
    */
    'database_options' => [
        'mysql' => [],
        'pgsql' => [],
    ],
];
