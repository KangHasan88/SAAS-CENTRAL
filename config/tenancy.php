<?php

return [
    'base_domain' => env('SAAS_BASE_DOMAIN'),

    'reserved_slugs' => [
        'admin',
        'api',
        'app',
        'assets',
        'billing',
        'central',
        'dashboard',
        'login',
        'root',
        'saas',
        'status',
        'support',
        'system',
        'www',
    ],

    'local_storage_root' => env(
        'TENANT_STORAGE_ROOT',
        storage_path('app/tenants'),
    ),

    'local_database_root' => env(
        'TENANT_DATABASE_ROOT',
        database_path('tenants'),
    ),

    'allow_sqlite_tenant_databases' => env('TENANT_SQLITE_DATABASES', env('APP_ENV') !== 'production'),

    'attachments' => [
        'max_kb' => env('TENANT_ATTACHMENT_MAX_KB', 5120),
        'allowed_mime_types' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'text/plain',
        ],
    ],

    /*
    | Only platform-owned PDO options belong here. Never hydrate arbitrary PDO
    | attributes from tenant records or request data.
    */
    'database_options' => [
        'mysql' => [],
        'pgsql' => [],
    ],
];
