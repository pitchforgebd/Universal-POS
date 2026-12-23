<?php

use Illuminate\Support\Facades\Route;
use Modules\Superadmin\Http\Controllers\SslCommerzController;

/*
 * SSLCommerz callbacks (prefix /api, no session, no CSRF).
 * SSLCommerz posts to these from its payment page; they must not start a new session,
 * otherwise the browser's login cookie would be replaced and the user logged out.
 */
Route::post('/sslcommerz/success', [SslCommerzController::class, 'success']);
Route::post('/sslcommerz/fail', [SslCommerzController::class, 'fail']);
Route::post('/sslcommerz/cancel', [SslCommerzController::class, 'cancel']);
Route::post('/sslcommerz/ipn', [SslCommerzController::class, 'ipn']);
