<?php

return [
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', ''),

    'fee' => (int) env('PAYMENT_FEE', 0),

    'sandbox' => (bool) env('PAYMENT_SANDBOX', env('APP_ENV', 'production') !== 'production'),
];
