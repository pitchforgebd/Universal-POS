<?php

namespace Modules\Superadmin\Http\Controllers;

use App\System;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\SaasNote;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Notifications\NewSubscriptionNotification;
use Modules\Superadmin\Utils\FeeUtil;
use Notification;

class BaseController extends Controller
{
    /**
     * Returns the list of all configured payment gateway
     *
     * @return Response
     */
    public function _payment_gateways()
    {
        $gateways = [];

        //Check if stripe is configured or not
        if (env('STRIPE_PUB_KEY') && env('STRIPE_SECRET_KEY')) {
            $gateways['stripe'] = 'Stripe';
        }

        //Check if paypal is configured or not
        if (env('PAYPAL_CLIENT_ID') && env('PAYPAL_APP_SECRET')) {
            $gateways['paypal'] = 'PayPal';
        }

        //Check if Razorpay is configured or not
        if ((env('RAZORPAY_KEY_ID') && env('RAZORPAY_KEY_SECRET'))) {
            $gateways['razorpay'] = 'Razor Pay';
        }

        //Check if Pesapal is configured or not
        if ((config('pesapal.consumer_key') && config('pesapal.consumer_secret'))) {
            $gateways['pesapal'] = 'PesaPal';
        }

        //check if Paystack is configured or not
        $system = System::getCurrency();
        if (in_array($system->country, ['Nigeria', 'Ghana']) && (config('paystack.publicKey') && config('paystack.secretKey'))) {
            $gateways['paystack'] = 'Paystack';
        }

        //check if Flutterwave is configured or not
        if (env('FLUTTERWAVE_PUBLIC_KEY') && env('FLUTTERWAVE_SECRET_KEY') && env('FLUTTERWAVE_ENCRYPTION_KEY')) {
            $gateways['flutterwave'] = 'Flutterwave';
        }

         //check if MY FATOORAH is configured or not
        if (env('MY_FATOORAH_API_KEY') && env('MY_FATOORAH_COUNTRY_ISO')) {
            $gateways['myfatoorah'] = 'My Fatoorah';
        }
        // check if offline payment is enabled or not
        $is_offline_payment_enabled = System::getProperty('enable_offline_payment');

        if ($is_offline_payment_enabled) {
            $gateways['offline'] = 'Offline';
        }

        // SSLCommerz (Bangladesh): bKash, Nagad, Rocket, cards and internet banking
        if (config('sslcommerz.store_id') && config('sslcommerz.store_password')) {
            $gateways['sslcommerz'] = 'bKash / Nagad / Card (SSLCommerz)';
        }

        // Bangladesh market: only gateways that work in Bangladesh are offered.
        // Stripe, PayPal, Razorpay, PesaPal, Paystack, Flutterwave and MyFatoorah are hidden
        // (their code stays; add a key here to bring one back).
        $bangladesh_gateways = ['offline', 'sslcommerz', 'bkash', 'nagad'];
        $gateways = array_intersect_key($gateways, array_flip($bangladesh_gateways));

        return $gateways;
    }

    /** Rules of the "plan and fee" fields, used when a shop is added and when a plan is renewed. */
    protected function planRules(Request $request)
    {
        return [
            'package_id' => ['required', Rule::exists('packages', 'id')->where('is_active', 1)->whereNull('deleted_at')],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'paid_how' => 'nullable|in:full,part,none,inst,trial',
            'fee' => 'required|numeric|min:0|max:99999999',
            'received' => 'nullable|numeric|min:0|max:'.(float) $request->input('fee'),
            'method' => ['nullable', Rule::in(FeeUtil::METHODS)],
            'reference' => 'nullable|string|max:191',
            'payment_due_date' => 'nullable|date',
            'installments' => 'nullable|required_if:paid_how,inst|integer|min:1|max:24',
            'first_installment' => 'nullable|required_if:paid_how,inst|date',
            'note' => 'nullable|string|max:1000',
        ];
    }

    /** Gives a plan from validated "plan and fee" fields: paid, part paid, unpaid, in instalments or as a free trial. */
    protected function givePlan($business_id, array $data)
    {
        $fees = app(FeeUtil::class);
        $how = $data['paid_how'] ?? null;
        $trial = $how == 'trial';
        $fee = $trial ? 0 : $data['fee'];
        $received = $trial || $how == 'none' ? 0 : round((float) ($data['received'] ?? 0), 2);
        $method = $data['method'] ?? 'cash';

        $subscription = $this->_add_subscription(null, null, $business_id, $data['package_id'], $trial ? null : $method, $data['reference'] ?? null, auth()->id(), true, [
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'price' => $fee,
            'payment_due_date' => $received < $fee ? ($data['payment_due_date'] ?? $data['start_date']) : null,
            'note' => $data['note'] ?? null,
            'is_trial' => $trial,
        ]);
        $fees->recordPayment($subscription, $received, $method, $data['reference'] ?? null, null, null, auth()->id());
        if ($how == 'inst') {
            $fees->setInstallments($subscription, $data['installments'], $data['first_installment']);
        }
        if ($trial) {
            // somebody should call before the trial runs out
            $call = Carbon::parse($data['end_date'])->subDays(2);
            SaasNote::create([
                'business_id' => $business_id,
                'note' => __('superadmin::saas.trial_call_note', ['date' => FeeUtil::date($data['end_date'])]),
                'follow_up_on' => $call->lt(Carbon::today()) ? Carbon::today()->toDateString() : $call->toDateString(),
                'created_by' => auth()->id(),
            ]);
        }
        SaasActivity::add($trial ? 'trial_given' : 'plan_given', $business_id, ['until' => $data['end_date'], 'amount' => $fee]);
        if ($received > 0) {
            SaasActivity::add('fee_received', $business_id, ['amount' => $received, 'method' => $method]);
        }

        return $subscription;
    }

    /**
     * Enter details for subscriptions
     *
     * $options (superadmin only): start_date, end_date, price, payment_due_date, note, is_trial.
     * With 'price' set the fee is not taken as paid: the caller records what was received.
     * $needs_approval keeps the subscription waiting until the superadmin approves it.
     *
     * @return object
     */
    public function _add_subscription($code, $price, $business_id, $package, $gateway, $payment_transaction_id, $user_id, $is_superadmin = false, $options = [], $needs_approval = false)
    {
        if (! is_object($package)) {
            $package = Package::active()->find($package);
        }

        $subscription = ['business_id' => $business_id,
            'package_id' => $package->id,
            'paid_via' => $gateway,
            'payment_transaction_id' => $payment_transaction_id,
        ];

        if ($needs_approval || ($package->price != 0 && (in_array($gateway, ['offline', 'pesapal']) && ! $is_superadmin))) {
            //If offline then dates will be decided when approved by superadmin
            $subscription['start_date'] = null;
            $subscription['end_date'] = null;
            $subscription['trial_end_date'] = null;
            $subscription['status'] = 'waiting';
        } else {
            $dates = $this->_get_package_dates($business_id, $package);

            $subscription['start_date'] = $dates['start'];
            $subscription['end_date'] = $dates['end'];
            $subscription['trial_end_date'] = $dates['trial'];
            $subscription['status'] = 'approved';
        }

        $subscription['package_price'] = empty($code) ? $package->price : $price;
        if ($is_superadmin) {
            $subscription['start_date'] = $options['start_date'] ?? $subscription['start_date'];
            $subscription['end_date'] = $options['end_date'] ?? $subscription['end_date'];
            $subscription['package_price'] = $options['price'] ?? $subscription['package_price'];
            $subscription['payment_due_date'] = $options['payment_due_date'] ?? null;
            $subscription['note'] = $options['note'] ?? null;
            $subscription['is_trial'] = ! empty($options['is_trial']);
        }
        $subscription['coupon_code'] = $code;
        $subscription['original_price'] = $package->price;
        $subscription['package_details'] = [
            'location_count' => $package->location_count,
            'user_count' => $package->user_count,
            'product_count' => $package->product_count,
            'invoice_count' => $package->invoice_count,
            'name' => $package->name,
        ];
        //Custom permissions.
        if (! empty($package->custom_permissions)) {
            foreach ($package->custom_permissions as $name => $value) {
                $subscription['package_details'][$name] = $value;
            }
        }

        $subscription['created_id'] = $user_id;
        $subscription = Subscription::create($subscription);

        /*
         * Online gateways and superadmin created subscriptions are approved on
         * creation. Offline and pesapal start as waiting and fire the hook when
         * they are approved later.
         */
        if ($subscription->status == 'approved') {
            // online gateways: the money is already in
            if (! isset($options['price'])) {
                app(\Modules\Superadmin\Utils\FeeUtil::class)->settle($subscription, $user_id);
            }
            app(\App\Utils\ModuleUtil::class)->getModuleData('after_subscription_approved', ['subscription' => $subscription]);
        }

        if (! $is_superadmin) {
            $email = System::getProperty('email');
            $is_notif_enabled = System::getProperty('enable_new_subscription_notification');

            if (! empty($email) && $is_notif_enabled == 1) {
                // the subscription is already saved (and maybe paid), so a mail problem must not look like a failure
                try {
                    Notification::route('mail', $email)
                        ->notify(new NewSubscriptionNotification($subscription));
                } catch (\Throwable $e) {
                    \Log::warning('New subscription email not sent: '.$e->getMessage());
                }
            }
        }

        return $subscription;
    }

    /**
     * The function returns the start/end/trial end date for a package.
     *
     * @param  int  $business_id
     * @param  object  $package
     * @return array
     */
    protected function _get_package_dates($business_id, $package)
    {
        $output = ['start' => '', 'end' => '', 'trial' => ''];

        //calculate start date
        $start_date = Subscription::end_date($business_id);
        $output['start'] = $start_date->toDateString();

        //Calculate end date
        if ($package->interval == 'days') {
            $output['end'] = $start_date->addDays($package->interval_count)->toDateString();
        } elseif ($package->interval == 'months') {
            $output['end'] = $start_date->addMonths($package->interval_count)->toDateString();
        } elseif ($package->interval == 'years') {
            $output['end'] = $start_date->addYears($package->interval_count)->toDateString();
        }

        $output['trial'] = $start_date->addDays($package->trial_days);

        return $output;
    }
}
