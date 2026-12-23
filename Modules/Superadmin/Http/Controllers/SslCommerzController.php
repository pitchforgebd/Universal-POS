<?php

namespace Modules\Superadmin\Http\Controllers;

use App\Business;
use App\BusinessLocation;
use App\System;
use App\Utils\ModuleUtil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\SslcommerzPayment;
use Modules\Superadmin\Entities\SuperadminCoupon;

/**
 * SSLCommerz checkout for subscription packages (bKash, Nagad, Rocket, cards ...).
 *
 * Flow:
 *  1. initiate()  (web, logged in)  - price is decided here, a pending row is stored and the
 *                                     user is sent to the SSLCommerz payment page.
 *  2. success / fail / cancel / ipn (api, no session) - SSLCommerz posts back here. The
 *                                     payment is confirmed with the SSLCommerz validation API
 *                                     and checked against the stored amount before the
 *                                     subscription is created. These routes run without the
 *                                     session middleware on purpose: the cross-site POST carries
 *                                     no login cookie and a new session would log the user out.
 *  3. finish()    (web, logged in)  - shows the result and returns to the subscription page.
 */
class SslCommerzController extends BaseController
{
    /**
     * Start a checkout for a package.
     */
    public function initiate(Request $request, $package_id)
    {
        if (! auth()->user()->can('superadmin.access_package_subscriptions')) {
            abort(403, 'Unauthorized action.');
        }

        if (! $this->isConfigured()) {
            return $this->backWithError('SSLCommerz is not configured. Ask the platform owner to add the store details.');
        }

        $business_id = $request->session()->get('user.business_id');
        $user_id = $request->session()->get('user.id');
        $package = Package::active()->find($package_id);

        if (empty($package) || ($package->is_private == 1 && ! auth()->user()->can('superadmin'))) {
            return $this->backWithError(__('superadmin::lang.not_allowed_for_package'));
        }

        $limit_check = app(ModuleUtil::class)->checkPackageLimitsBeforeSubscription($package, $business_id);
        if (! $limit_check['success']) {
            return $this->backWithError($limit_check['msg']);
        }

        [$amount, $coupon_code] = $this->priceFor($package, $business_id, $request->input('coupon_code'));

        if ($amount <= 0) {
            // free after discount: the normal pay page subscribes it without a gateway
            return redirect()->action([SubscriptionController::class, 'pay'], [$package->id, 'code' => $coupon_code]);
        }

        $currency = optional(System::getCurrency())->code ?: 'BDT';
        $business = Business::find($business_id);
        $location = BusinessLocation::where('business_id', $business_id)->first();
        $owner = optional($business)->owner;

        $payment = SslcommerzPayment::create([
            'tran_id' => 'SUB'.$business_id.'-'.strtoupper(uniqid()),
            'business_id' => $business_id,
            'package_id' => $package->id,
            'user_id' => $user_id,
            'coupon_code' => $coupon_code,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'pending',
        ]);

        $response = Http::asForm()->timeout(30)->post($this->endpoint('session'), [
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'total_amount' => number_format($amount, 2, '.', ''),
            'currency' => $currency,
            'tran_id' => $payment->tran_id,
            'success_url' => url('api/sslcommerz/success'),
            'fail_url' => url('api/sslcommerz/fail'),
            'cancel_url' => url('api/sslcommerz/cancel'),
            'ipn_url' => url('api/sslcommerz/ipn'),
            'cus_name' => optional($business)->name ?: 'Subscriber',
            'cus_email' => optional($owner)->email ?: 'no-reply@example.com',
            'cus_add1' => optional($location)->landmark ?: (optional($location)->city ?: 'N/A'),
            'cus_city' => optional($location)->city ?: 'N/A',
            'cus_postcode' => optional($location)->zip_code ?: '0000',
            'cus_country' => optional($location)->country ?: 'Bangladesh',
            'cus_phone' => optional($location)->mobile ?: '00000000000',
            'shipping_method' => 'NO',
            'num_of_item' => 1,
            'product_name' => $package->name.' subscription',
            'product_category' => 'Subscription',
            'product_profile' => 'non-physical-goods',
            'value_a' => $payment->id,
        ]);

        $body = $response->json() ?: [];
        if (! $response->successful() || ($body['status'] ?? '') !== 'SUCCESS' || empty($body['GatewayPageURL'])) {
            $payment->update(['status' => 'failed', 'gateway_response' => json_encode($body)]);
            Log::warning('SSLCommerz session failed', ['tran_id' => $payment->tran_id, 'reason' => $body['failedreason'] ?? $response->status()]);

            return $this->backWithError('Could not start the SSLCommerz payment: '.($body['failedreason'] ?? 'gateway did not respond'));
        }

        return redirect()->away($body['GatewayPageURL']);
    }

    /**
     * SSLCommerz posts here after a successful payment (browser redirect).
     */
    public function success(Request $request)
    {
        $payment = $this->confirm($request->input('tran_id'), $request->input('val_id'));

        return $this->toFinish($payment, $request->input('tran_id'));
    }

    /**
     * Server to server notification (works on a public server; harmless when repeated).
     */
    public function ipn(Request $request)
    {
        if ($request->input('status') === 'VALID' || $request->input('status') === 'VALIDATED') {
            $this->confirm($request->input('tran_id'), $request->input('val_id'));
        }

        return response('OK');
    }

    public function fail(Request $request)
    {
        return $this->closeUnpaid($request, 'failed');
    }

    public function cancel(Request $request)
    {
        return $this->closeUnpaid($request, 'cancelled');
    }

    /**
     * Shows the result to the logged in user and returns to the subscription page.
     */
    public function finish(Request $request)
    {
        $payment = SslcommerzPayment::where('tran_id', $request->input('tran_id'))
            ->where('business_id', $request->session()->get('user.business_id'))
            ->first();

        // callback lost (blocked browser, network): ask SSLCommerz about this transaction
        if (! empty($payment) && $payment->status === 'pending') {
            $payment = $this->reconcile($payment);
        }

        if (empty($payment)) {
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        } elseif ($payment->status === 'paid') {
            $output = ['success' => 1, 'msg' => 'Payment received through SSLCommerz. Your subscription is active.'];
        } elseif ($payment->status === 'cancelled') {
            $output = ['success' => 0, 'msg' => 'Payment was cancelled. No money was taken.'];
        } else {
            $output = ['success' => 0, 'msg' => 'Payment was not completed. Please try again or choose another method.'];
        }

        return redirect()->action([SubscriptionController::class, 'index'])->with('status', $output);
    }

    /**
     * Confirms a payment with the validation API and creates the subscription once.
     */
    protected function confirm($tran_id, $val_id)
    {
        if (empty($tran_id) || empty($val_id)) {
            return null;
        }

        $payment = SslcommerzPayment::where('tran_id', $tran_id)->first();
        if (empty($payment) || $payment->status === 'paid') {
            return $payment;
        }

        $response = Http::timeout(30)->get($this->endpoint('validation'), [
            'val_id' => $val_id,
            'store_id' => config('sslcommerz.store_id'),
            'store_passwd' => config('sslcommerz.store_password'),
            'format' => 'json',
        ]);
        $data = $response->json() ?: [];

        if (! $response->successful() || empty($data['status'])) {
            // could not reach SSLCommerz: keep it pending, the IPN or a retry can confirm it
            Log::warning('SSLCommerz validation unreachable', ['tran_id' => $tran_id, 'http' => $response->status()]);

            return $payment;
        }

        // currency_type / currency_amount are filled only for converted payments; for BDT
        // payments SSLCommerz sends them as empty strings, so fall back on empty, not just null.
        $paid_currency = ($data['currency_type'] ?? '') ?: ($data['currency'] ?? '');
        $paid_amount = ($data['currency_amount'] ?? '') !== '' ? $data['currency_amount'] : ($data['amount'] ?? 0);

        $valid = in_array($data['status'] ?? '', ['VALID', 'VALIDATED'])
            && ($data['tran_id'] ?? '') === $payment->tran_id
            && strtoupper($paid_currency) === strtoupper($payment->currency)
            && abs((float) $paid_amount - (float) $payment->amount) < 0.01;

        if (! $valid) {
            $payment->update(['status' => 'failed', 'val_id' => $val_id, 'gateway_response' => json_encode($data)]);
            Log::warning('SSLCommerz validation failed', ['tran_id' => $tran_id, 'status' => $data['status'] ?? null]);

            return $payment;
        }

        try {
            $this->createSubscriptionFor($payment, $data, $val_id);
        } catch (\Throwable $e) {
            // money is confirmed by SSLCommerz: keep the record so the owner can approve it by hand
            $payment->update(['status' => 'review', 'val_id' => $val_id, 'gateway_response' => json_encode($data)]);
            Log::error('SSLCommerz paid but subscription not created', ['tran_id' => $tran_id, 'error' => $e->getMessage()]);
        }

        return $payment->fresh();
    }

    /**
     * Creates the subscription for a confirmed payment, once.
     */
    protected function createSubscriptionFor(SslcommerzPayment $payment, array $data, $val_id)
    {
        DB::transaction(function () use ($payment, $data, $val_id) {
            $payment = SslcommerzPayment::where('id', $payment->id)->lockForUpdate()->first();
            if ($payment->status === 'paid') {
                return;
            }

            $subscription = $this->_add_subscription(
                $payment->coupon_code,
                $payment->amount,
                $payment->business_id,
                $payment->package_id,
                'sslcommerz',
                $data['bank_tran_id'] ?? $payment->tran_id,
                $payment->user_id
            );

            $payment->update([
                'status' => 'paid',
                'val_id' => $val_id,
                'bank_tran_id' => $data['bank_tran_id'] ?? null,
                'card_type' => $data['card_type'] ?? null,
                'subscription_id' => optional($subscription)->id,
                'gateway_response' => json_encode($data),
            ]);
        });
    }

    /**
     * Looks a pending payment up by transaction id and confirms it if SSLCommerz has it as paid.
     */
    public function reconcile(SslcommerzPayment $payment)
    {
        if ($payment->status !== 'pending' || ! $this->isConfigured()) {
            return $payment;
        }

        try {
            $response = Http::timeout(30)->get($this->endpoint('query'), [
                'tran_id' => $payment->tran_id,
                'store_id' => config('sslcommerz.store_id'),
                'store_passwd' => config('sslcommerz.store_password'),
                'format' => 'json',
            ]);
        } catch (\Throwable $e) {
            return $payment;
        }

        $data = $response->json() ?: [];
        // one transaction comes back as an object, several as "element"
        $rows = ! empty($data['element']) && is_array($data['element']) ? $data['element'] : [$data];

        foreach ($rows as $row) {
            if (in_array($row['status'] ?? '', ['VALID', 'VALIDATED']) && ! empty($row['val_id'])) {
                return $this->confirm($payment->tran_id, $row['val_id']) ?: $payment;
            }
        }

        return $payment;
    }

    protected function closeUnpaid(Request $request, $status)
    {
        $payment = SslcommerzPayment::where('tran_id', $request->input('tran_id'))->first();
        if (! empty($payment) && $payment->status === 'pending') {
            $payment->update(['status' => $status, 'gateway_response' => json_encode($request->except(['store_passwd']))]);
        }

        return $this->toFinish($payment, $request->input('tran_id'));
    }

    protected function toFinish($payment, $tran_id)
    {
        return redirect()->to(url('subscription/sslcommerz/finish').'?tran_id='.urlencode((string) $tran_id));
    }

    /**
     * Package price for this business, with the same coupon rules as the pay page.
     *
     * @return array [amount, coupon_code|null]
     */
    protected function priceFor(Package $package, $business_id, $code)
    {
        $price = (float) $package->price;
        if (empty($code)) {
            return [$price, null];
        }

        $coupon = SuperadminCoupon::where('coupon_code', $code)->first();
        if (empty($coupon)) {
            return [$price, null];
        }

        $package_ids = json_decode($coupon->applied_on_packages);
        $business_ids = json_decode($coupon->applied_on_business);
        $today = Carbon::now()->toDateString();

        $applies = $coupon->is_active == 1
            && ((is_array($package_ids) && in_array($package->id, $package_ids)) || is_null($coupon->applied_on_packages))
            && ((is_array($business_ids) && in_array($business_id, $business_ids)) || is_null($coupon->applied_on_business))
            && (is_null($coupon->expiry_date) || Carbon::parse($coupon->expiry_date)->greaterThanOrEqualTo($today));

        if (! $applies) {
            return [$price, null];
        }

        $discount = $coupon->discount_type == 'percentage' ? $price * ($coupon->discount / 100) : (float) $coupon->discount;

        return [max(0, round($price - $discount, 2)), $code];
    }

    protected function isConfigured()
    {
        return ! empty(config('sslcommerz.store_id')) && ! empty(config('sslcommerz.store_password'));
    }

    protected function endpoint($type)
    {
        return config('sslcommerz.endpoints.'.(config('sslcommerz.sandbox') ? 'sandbox' : 'live').'.'.$type);
    }

    protected function backWithError($msg)
    {
        return redirect()->back()->with('status', ['success' => 0, 'msg' => $msg]);
    }
}
