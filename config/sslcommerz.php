<?php

/*
 * SSLCommerz payment gateway (Bangladesh): bKash, Nagad, Rocket, cards, internet banking.
 * Used by Superadmin for subscription payments. Set the values in Superadmin >
 * Super Admin Settings > Payment Gateways (they are written to .env).
 *
 * Sandbox test store from the SSLCommerz developer docs: store id "testbox", password "qwerty".
 */

return [
    'store_id' => env('SSLCOMMERZ_STORE_ID'),
    'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
    'sandbox' => filter_var(env('SSLCOMMERZ_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),

    'endpoints' => [
        'sandbox' => [
            'session' => 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php',
            'validation' => 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php',
            'query' => 'https://sandbox.sslcommerz.com/validator/api/merchantTransIDvalidationAPI.php',
        ],
        'live' => [
            'session' => 'https://securepay.sslcommerz.com/gwprocess/v4/api.php',
            'validation' => 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php',
            'query' => 'https://securepay.sslcommerz.com/validator/api/merchantTransIDvalidationAPI.php',
        ],
    ],
];
