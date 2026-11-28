<?php

return [
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'portal-lari-demo-secret'),

    'fee' => (int) env('PAYMENT_FEE', 0),

    'sandbox' => (bool) env('PAYMENT_SANDBOX', true),
];
