<?php

return [
    'platform_admin' => [
        'email' => env('MOLOFY_ADMIN_EMAIL'),
        'password' => env('MOLOFY_ADMIN_PASSWORD'),
        'name' => env('MOLOFY_ADMIN_NAME'),
    ],

    /**
     * Provider scan path.
     */
    'provider_scan_path' => env('MOLOFY_PROVIDER_SCAN_PATH', 'scan/providers'),

    /**
     * Number of digits in the generated scan PIN.
     */
    'provider_pin_length' => 6,

    /**
     * Queue the provider scan-access credential email.
     */
    'queue_provider_scan_access' => false,
];
