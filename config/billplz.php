<?php

return [

    'sandbox' => env('BILLPLZ_SANDBOX', true),

    'api_key' => env('BILLPLZ_API_KEY'),

    'collection_id' => env('BILLPLZ_COLLECTION_ID'),

    'x_signature_key' => env('BILLPLZ_X_SIGNATURE_KEY'),

    'sandbox_url' => 'https://www.billplz-sandbox.com/api',

    'production_url' => 'https://www.billplz.com/api',

    'currency' => 'MYR',

    'payment_method' => 'fpx',

    'min_amount_sen' => 100,

    'max_amount_sen' => 3000000,

    'payment_expiry_minutes' => (int) env('BILLPLZ_PAYMENT_EXPIRY_MINUTES', 30),

    'callback_url' => env('BILLPLZ_CALLBACK_URL'),

    'redirect_url' => env('BILLPLZ_REDIRECT_URL'),

];