<?php

namespace App\Http\Controllers;

use App\Business;
use App\CourierBooking;
use App\Transaction;
use App\Utils\CourierUtil;
use Illuminate\Http\Request;

/**
 * Courier booking (Steadfast, Pathao, RedX) for sales that are shipped to the customer.
 */
class CourierController extends Controller
{
    protected $courierUtil;

    public function __construct(CourierUtil $courierUtil)
    {
        $this->courierUtil = $courierUtil;
    }

    protected function canShip()
    {
        $user = auth()->user();

        return $user->can('access_shipping') || $user->can('access_own_shipping') || $user->can('access_commission_agent_shipping')
            || $user->hasRole('Admin#'.session('business.id'));
    }

    /* ------------------------------------------------------------------ settings */

    public function settings()
    {
        if (! auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business = Business::findOrFail(request()->session()->get('user.business_id'));
        $settings = $this->courierUtil->settings($business);
        $couriers = CourierUtil::COURIERS;

        return view('courier.settings', compact('settings', 'couriers'));
    }

    public function updateSettings(Request $request)
    {
        if (! auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business = Business::findOrFail($request->session()->get('user.business_id'));
        $current = $this->courierUtil->settings($business);
        $settings = $this->collectSettings($request, $current);

        $business->courier_settings = $settings;
        $business->save();

        return redirect()->action([self::class, 'settings'])
            ->with('status', ['success' => 1, 'msg' => __('courier.settings_saved')]);
    }

    /**
     * Tests the keys typed on the settings page (saved or not).
     */
    public function testConnection(Request $request, $courier)
    {
        if (! auth()->user()->can('business_settings.access') || empty(CourierUtil::COURIERS[$courier])) {
            abort(403, 'Unauthorized action.');
        }

        $business = Business::findOrFail($request->session()->get('user.business_id'));
        $s = $this->collectSettings($request, $this->courierUtil->settings($business))[$courier];

        if (! $this->courierUtil->isConfigured($courier, $s)) {
            return ['success' => false, 'msg' => __('courier.fill_keys')];
        }

        try {
            if ($courier == 'pathao') {
                // one call: the store list proves the login and fills the store dropdown
                \Illuminate\Support\Facades\Cache::forget($this->courierUtil->pathaoTokenKey($business->id, $s));
                $stores = $this->courierUtil->pathaoStores($business->id, $s);

                return ['success' => true, 'msg' => __('courier.connected_stores', ['count' => count($stores)]), 'stores' => $stores];
            }

            return ['success' => true, 'msg' => $this->courierUtil->testConnection($business, $courier, $s)];
        } catch (\RuntimeException $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    /**
     * Secrets are never sent back to the browser; an empty secret field keeps the saved value.
     */
    protected function collectSettings(Request $request, array $current)
    {
        $fields = [
            'steadfast' => ['api_key', 'secret_key'],
            'pathao' => ['client_id', 'client_secret', 'username', 'password', 'store_id', 'default_weight', 'delivery_type'],
            'redx' => ['access_token', 'pickup_store_id', 'default_weight'],
        ];
        $secrets = ['secret_key', 'client_secret', 'password', 'access_token'];
        $input = (array) $request->input('courier', []);

        $settings = [];
        foreach ($fields as $courier => $keys) {
            $in = (array) ($input[$courier] ?? []);
            $s = ['enabled' => ! empty($in['enabled']) ? 1 : 0];
            if (in_array($courier, ['pathao', 'redx'])) {
                $s['sandbox'] = ! empty($in['sandbox']) ? 1 : 0;
            }
            foreach ($keys as $key) {
                $value = trim((string) ($in[$key] ?? ''));
                if (in_array($key, $secrets) && $value === '') {
                    $value = $current[$courier][$key] ?? '';
                }
                $s[$key] = $value;
            }
            $settings[$courier] = $s;
        }

        return $settings;
    }

    /* ------------------------------------------------------------------ booking */

    public function create($transaction_id)
    {
        if (! $this->canShip()) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $transaction = Transaction::where('business_id', $business_id)->where('type', 'sell')
            ->with(['contact', 'sell_lines.product', 'payment_lines'])->findOrFail($transaction_id);

        $business = Business::find($business_id);
        $couriers = $this->courierUtil->enabledCouriers($business);
        $settings = $this->courierUtil->settings($business);
        $bookings = CourierBooking::where('transaction_id', $transaction->id)->latest('id')->get();

        $paid = $transaction->payment_lines->sum(function ($p) {
            return $p->is_return ? -1 * $p->amount : $p->amount;
        });
        $due = max(0, $transaction->final_total - $paid);

        $contact = $transaction->contact;
        $address = $transaction->shipping_address ?: trim(implode(', ', array_filter([
            $contact->address_line_1 ?? null, $contact->address_line_2 ?? null, $contact->city ?? null, $contact->state ?? null,
        ])));
        $items = $transaction->sell_lines->map(function ($l) {
            return ($l->product->name ?? '').' x'.(float) $l->quantity;
        })->implode(', ');

        $defaults = [
            'recipient_name' => $contact->name ?? '',
            'recipient_phone' => $this->courierUtil->normalizePhone($contact->mobile ?? '') ?: ($contact->mobile ?? ''),
            'recipient_address' => $address,
            'cod_amount' => round($due, 2),
            'item_description' => mb_substr($items, 0, 200),
            'parcel_value' => round($transaction->final_total),
            'item_quantity' => max(1, (int) round($transaction->sell_lines->sum('quantity'))),
        ];

        return view('courier.book', compact('transaction', 'couriers', 'settings', 'bookings', 'defaults'));
    }

    public function store(Request $request, $transaction_id)
    {
        if (! $this->canShip()) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'courier' => 'required|in:'.implode(',', array_keys(CourierUtil::COURIERS)),
            'recipient_name' => 'required|string|min:3|max:64',
            'recipient_phone' => 'required|string|max:20',
            'recipient_address' => 'required|string|min:10|max:220',
            'cod_amount' => 'required|numeric|min:0',
            'weight' => 'nullable|numeric|min:0.1|max:50',
            'note' => 'nullable|string|max:250',
            'item_description' => 'nullable|string|max:250',
        ]);

        $business_id = $request->session()->get('user.business_id');
        $transaction = Transaction::where('business_id', $business_id)->where('type', 'sell')->findOrFail($transaction_id);

        try {
            $booking = $this->courierUtil->book(Business::find($business_id), $transaction, $request->input('courier'),
                $request->only(['recipient_name', 'recipient_phone', 'recipient_address', 'cod_amount', 'item_description', 'note',
                    'weight', 'store_id', 'delivery_type', 'delivery_area_id', 'delivery_area', 'parcel_value', 'item_quantity', ]),
                auth()->id());

            activity()->performedOn($transaction)->causedBy(auth()->user())
                ->withProperties(['courier' => $booking->courier, 'consignment_id' => $booking->consignment_id])
                ->log('courier_booked');

            return ['success' => true, 'msg' => __('courier.booked', [
                'courier' => CourierUtil::COURIERS[$booking->courier],
                'code' => $booking->tracking_code ?: $booking->consignment_id,
            ])];
        } catch (\RuntimeException $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    public function refresh($id)
    {
        if (! $this->canShip()) {
            abort(403, 'Unauthorized action.');
        }

        $booking = CourierBooking::where('business_id', request()->session()->get('user.business_id'))->findOrFail($id);
        try {
            $booking = $this->courierUtil->refresh($booking);

            return ['success' => true, 'msg' => __('courier.status_now', ['status' => $this->courierUtil->statusLabel($booking->status)])];
        } catch (\RuntimeException $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    public function redxAreas()
    {
        if (! $this->canShip()) {
            abort(403, 'Unauthorized action.');
        }

        $s = $this->courierUtil->settings(request()->session()->get('user.business_id'))['redx'];
        try {
            return ['success' => true, 'areas' => $this->courierUtil->redxAreas($s)];
        } catch (\RuntimeException $e) {
            return ['success' => false, 'msg' => $e->getMessage(), 'areas' => []];
        }
    }
}
