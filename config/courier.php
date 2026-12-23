<?php

/*
 * Bangladesh courier APIs. Credentials are saved per business (Settings -> Courier);
 * only the hosts live here. The *_URL env keys exist for testing against a mock server.
 */
return [
    'steadfast' => [
        'base_url' => env('COURIER_STEADFAST_URL', 'https://portal.packzy.com/api/v1'),
    ],

    'pathao' => [
        'base_url' => env('COURIER_PATHAO_URL', 'https://api-hermes.pathao.com'),
        'sandbox_url' => env('COURIER_PATHAO_SANDBOX_URL', 'https://courier-api-sandbox.pathao.com'),
    ],

    'redx' => [
        'base_url' => env('COURIER_REDX_URL', 'https://openapi.redx.com.bd/v1.0.0-beta'),
        'sandbox_url' => env('COURIER_REDX_SANDBOX_URL', 'https://sandbox.redx.com.bd/v1.0.0-beta'),
    ],

    'timeout' => 30,
];
