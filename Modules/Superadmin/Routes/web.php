<?php

// use App\Http\Controllers\BusinessController;
// use App\Http\Controllers\Modules;
// use Illuminate\Support\Facades\Route;

Route::get('/pricing', [Modules\Superadmin\Http\Controllers\PricingController::class, 'index'])->name('pricing');
Route::get('/package-duration-update', [Modules\Superadmin\Http\Controllers\PricingController::class, 'package_duration_update'])->name('package_duration_update');

Route::middleware('web', 'SetSessionData', 'auth', 'language', 'timezone', 'AdminSidebarMenu', 'superadmin')->prefix('superadmin')->group(function () {
    Route::get('/install', [Modules\Superadmin\Http\Controllers\InstallController::class, 'index']);
    Route::post('/install', [Modules\Superadmin\Http\Controllers\InstallController::class, 'install']);
    Route::get('/install/update', [Modules\Superadmin\Http\Controllers\InstallController::class, 'update']);
    Route::get('/install/uninstall', [Modules\Superadmin\Http\Controllers\InstallController::class, 'uninstall']);
    Route::post('/install/update', [Modules\Superadmin\Http\Controllers\InstallController::class, 'updateExecute']);

    Route::get('/', [Modules\Superadmin\Http\Controllers\SuperadminController::class, 'index']);
    Route::get('/stats', [Modules\Superadmin\Http\Controllers\SuperadminController::class, 'stats']);

    Route::post('/{business_id}/toggle-active/{is_active}', [Modules\Superadmin\Http\Controllers\BusinessController::class, 'toggleActive']);

    Route::get('/users/{business_id}', [Modules\Superadmin\Http\Controllers\BusinessController::class, 'usersList']);
    Route::post('/update-password', [Modules\Superadmin\Http\Controllers\BusinessController::class, 'updatePassword']);

    Route::resource('/business', Modules\Superadmin\Http\Controllers\BusinessController::class);

    // fees
    Route::get('/fees', [Modules\Superadmin\Http\Controllers\FeesController::class, 'index']);
    Route::get('/fees/payments', [Modules\Superadmin\Http\Controllers\FeesController::class, 'payments']);
    Route::get('/fees/payments/{id}/receipt', [Modules\Superadmin\Http\Controllers\FeesController::class, 'receipt']);
    Route::delete('/fees/payments/{id}', [Modules\Superadmin\Http\Controllers\FeesController::class, 'destroy']);
    Route::get('/fees/{business_id}/receive', [Modules\Superadmin\Http\Controllers\FeesController::class, 'create']);
    Route::post('/fees/{business_id}/receive', [Modules\Superadmin\Http\Controllers\FeesController::class, 'store']);
    Route::post('/fees/{business_id}/remind', [Modules\Superadmin\Http\Controllers\FeesController::class, 'remind']);
    Route::post('/fees/{business_id}/sms', [Modules\Superadmin\Http\Controllers\FeesController::class, 'sms']);
    Route::get('/fees/{business_id}/installments/{subscription_id}', [Modules\Superadmin\Http\Controllers\FeesController::class, 'installments']);
    Route::post('/fees/{business_id}/installments/{subscription_id}', [Modules\Superadmin\Http\Controllers\FeesController::class, 'saveInstallments']);

    // team notes, tickets, notices, staff, history, reminders and reports
    Route::post('/notes', [Modules\Superadmin\Http\Controllers\NotesController::class, 'store']);
    Route::post('/notes/{id}/done', [Modules\Superadmin\Http\Controllers\NotesController::class, 'done']);
    Route::delete('/notes/{id}', [Modules\Superadmin\Http\Controllers\NotesController::class, 'destroy']);
    Route::get('/tickets', [Modules\Superadmin\Http\Controllers\TicketsController::class, 'index']);
    Route::get('/tickets/{id}', [Modules\Superadmin\Http\Controllers\TicketsController::class, 'show']);
    Route::post('/tickets/{id}/reply', [Modules\Superadmin\Http\Controllers\TicketsController::class, 'reply']);
    Route::post('/tickets/{id}/close', [Modules\Superadmin\Http\Controllers\TicketsController::class, 'close']);
    Route::resource('/notices', Modules\Superadmin\Http\Controllers\NoticesController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    Route::resource('/staff', Modules\Superadmin\Http\Controllers\StaffController::class)->except(['show']);
    Route::get('/activity', [Modules\Superadmin\Http\Controllers\ActivityController::class, 'index']);
    Route::get('/reminders', [Modules\Superadmin\Http\Controllers\RemindersController::class, 'edit']);
    Route::put('/reminders', [Modules\Superadmin\Http\Controllers\RemindersController::class, 'update']);
    Route::post('/reminders/test', [Modules\Superadmin\Http\Controllers\RemindersController::class, 'test']);
    Route::get('/reports/income', [Modules\Superadmin\Http\Controllers\ReportsController::class, 'income']);
    Route::get('/reports/income/export', [Modules\Superadmin\Http\Controllers\ReportsController::class, 'export']);


    Route::resource('/packages', 'Modules\Superadmin\Http\Controllers\PackagesController');

    Route::resource('/coupons', 'Modules\Superadmin\Http\Controllers\CouponController');
    Route::get('/coupons/{id}/destroy', [Modules\Superadmin\Http\Controllers\CouponController::class, 'destroy']);
    
    Route::get('/settings', [Modules\Superadmin\Http\Controllers\SuperadminSettingsController::class, 'edit']);
    Route::put('/settings', [Modules\Superadmin\Http\Controllers\SuperadminSettingsController::class, 'update']);

    Route::get('/edit-subscription/{id}', [Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController::class, 'editSubscription']);
    Route::post('/update-subscription', [Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController::class, 'updateSubscription']);
    Route::resource('/superadmin-subscription', 'Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController');

    Route::get('/communicator', [Modules\Superadmin\Http\Controllers\CommunicatorController::class, 'index']);
    Route::post('/communicator/send', [Modules\Superadmin\Http\Controllers\CommunicatorController::class, 'send']);
    Route::get('/communicator/get-history', [Modules\Superadmin\Http\Controllers\CommunicatorController::class, 'getHistory']);

    Route::resource('/frontend-pages', 'Modules\Superadmin\Http\Controllers\PageController');
});

Route::middleware('web', 'SetSessionData', 'auth', 'language', 'timezone', 'AdminSidebarMenu')->group(function () {
    // help and setup guide inside the shop
    Route::get('/support', [Modules\Superadmin\Http\Controllers\SupportController::class, 'index']);
    Route::post('/support', [Modules\Superadmin\Http\Controllers\SupportController::class, 'store']);
    Route::get('/support/image/{message_id}', [Modules\Superadmin\Http\Controllers\SupportController::class, 'image']);
    Route::get('/support/{id}', [Modules\Superadmin\Http\Controllers\SupportController::class, 'show']);
    Route::post('/support/{id}/reply', [Modules\Superadmin\Http\Controllers\SupportController::class, 'reply']);
    Route::post('/setup-guide/hide', [Modules\Superadmin\Http\Controllers\SetupGuideController::class, 'hide']);
    Route::get('/setup-guide/test-receipt', [Modules\Superadmin\Http\Controllers\SetupGuideController::class, 'testReceipt']);

    //Routes related to paypal checkout
    Route::post('/paypal-express-checkout', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'paypalExpressCheckout'])->name('paypalExpressCheckout');

    Route::post('/capture-paypal-order', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'capturePaypalOrder'])->name('capturePaypalOrder');


    Route::get('/subscription/post-flutterwave-payment', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'postFlutterwavePaymentCallback']);

    Route::post('/subscription/pay-stack', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'getRedirectToPaystack']);
    Route::get('/subscription/post-payment-pay-stack-callback', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'postPaymentPaystackCallback']);

    //Routes related to pesapal checkout
    Route::get('/subscription/{package_id}/pesapal-callback', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pesapalCallback'])->name('pesapalCallback');

    // SSLCommerz (Bangladesh: bKash, Nagad, Rocket, cards) - start a checkout, then show the result
    Route::post('/subscription/{package_id}/sslcommerz', [Modules\Superadmin\Http\Controllers\SslCommerzController::class, 'initiate']);
    Route::get('/subscription/sslcommerz/finish', [Modules\Superadmin\Http\Controllers\SslCommerzController::class, 'finish']);
    Route::get('/subscription/{package_id}/pay', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'pay']);
    Route::any('/subscription/{package_id?}/confirm', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'confirm'])->name('subscription-confirm');
    Route::get('/all-subscriptions', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'allSubscriptions']);

    Route::get('/subscription/{package_id}/register-pay', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'registerPay'])->name('register-pay');

    Route::resource('/subscription', 'Modules\Superadmin\Http\Controllers\SubscriptionController')->only(['index', 'show']);

    Route::get('/subscription/{subcription_id}/force-active', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'forceActive'])->name('force-active');
    Route::get('/myfatoorah-callback', [Modules\Superadmin\Http\Controllers\SubscriptionController::class, 'myfatoorahcallback'])->name('myfatoorah_callback');
});

Route::get('/page/{slug}', [Modules\Superadmin\Http\Controllers\PageController::class, 'showPage'])->name('frontend-pages');
