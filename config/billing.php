<?php

return [
    'legal_entity' => [
        'name' => env('BILLING_LEGAL_ENTITY_NAME', 'Nama Badan Hukum'),
        'tax_id' => env('BILLING_LEGAL_ENTITY_TAX_ID', '-'),
        'address' => env('BILLING_LEGAL_ENTITY_ADDRESS', '-'),
    ],

    'tax' => [
        'enabled' => (bool) env('BILLING_TAX_ENABLED', false),
        'label' => env('BILLING_TAX_LABEL', 'PPN'),
        'rate' => (float) env('BILLING_TAX_RATE', 0.11),
    ],

    'invoice' => [
        'prefix' => env('BILLING_INVOICE_PREFIX', 'INV'),
        'due_days' => (int) env('BILLING_INVOICE_DUE_DAYS', 14),
        'notes' => env('BILLING_INVOICE_NOTES', 'Invoice diterbitkan oleh Central Billing.'),
    ],

    'bank_account' => [
        'bank_name' => env('BILLING_BANK_NAME', '-'),
        'account_number' => env('BILLING_BANK_ACCOUNT_NUMBER', '-'),
        'account_name' => env('BILLING_BANK_ACCOUNT_NAME', '-'),
    ],

    'platform' => [
        'base_domain' => env('PLATFORM_BASE_DOMAIN', 'saas.kurmigo.id'),
        'tenant_domain_pattern' => env('PLATFORM_TENANT_DOMAIN_PATTERN', '{tenant}.saas.kurmigo.id'),
    ],
];
