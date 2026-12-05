<?php

return [
    // Read by Laravel's TrustProxies middleware. Comma-separated IPs or CIDR ranges.
    'proxies' => env('TRUSTED_PROXIES', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'),
];
