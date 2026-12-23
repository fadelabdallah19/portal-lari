<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxy Addresses
    |--------------------------------------------------------------------------
    |
    | Comma-separated proxy IP addresses/CIDRs, or "*" to trust the calling
    | proxy (appropriate for Vercel's managed edge proxy).
    |
    */
    'proxies' => env('TRUSTED_PROXIES', '*'),
];
