<?php

return [
    // Proxy IPs allowed to set X-Forwarded-* headers (comma separated).
    'trusted_proxies' => array_values(array_filter(explode(',', (string) env('TRUSTED_PROXIES', '')))),

    // First administrator, created by RoleSeeder.
    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
