<?php

use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware(['auth:api', 'scopes:profile'])->get('/user', function (Request $request) {
    return $request->user()->only(['id', 'business_id', 'username', 'surname', 'first_name', 'last_name', 'email', 'language']);
});
