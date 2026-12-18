<?php

return [
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', ''),

    'fee' => (int) env('PAYMENT_FEE', 0),

    'sandbox' => (bool) env('PAYMENT_SANDBOX', env('APP_ENV', 'production') !== 'production'),

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY', ''),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'enabled_payments' => [
            'other_qris',
            'bca_va',
            'bni_va',
            'bri_va',
            'permata_va',
            'cimb_va',
            'echannel',
            'other_va',
        ],
    ],
];
