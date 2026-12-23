<?php

namespace App\Utils;

use App\Business;
use App\CourierBooking;
use App\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Bangladesh courier booking: Steadfast, Pathao and RedX.
 *
 * API references used:
 *  - Steadfast: Api-Key / Secret-Key headers, POST /create_order, GET /status_by_cid/{id}
 *  - Pathao: POST aladdin/api/v1/issue-token (grant_type=password), POST aladdin/api/v1/orders,
 *    GET aladdin/api/v1/orders/{id}/info, GET aladdin/api/v1/stores (shapes checked on the sandbox)
 *  - RedX: API-ACCESS-TOKEN: Bearer {token}, POST /parcel, GET /parcel/info/{id}, GET /areas
 *
 * Errors are thrown as \RuntimeException with a message that can be shown to the cashier.
 */
class CourierUtil
{
    public const COURIERS = [
        'steadfast' => 'Steadfast',
        'pathao' => 'Pathao',
        'redx' => 'RedX',
    ];

    // courier statuses after which nothing changes any more
    protected const FINAL_DELIVERED = ['delivered', 'partial_delivered', 'partial_delivery'];

    protected const FINAL_CANCELLED = ['cancelled', 'canceled', 'returned', 'return', 'paid_return',
        'cancelled_return_received', 'partial_delivered_return_received', ];

    /* ------------------------------------------------------------------ settings */

    public function settings($business)
    {
        $business = $business instanceof Business ? $business : Business::find($business);
        $settings = ! empty($business->courier_settings) && is_array($business->courier_settings) ? $business->courier_settings : [];

        foreach (array_keys(self::COURIERS) as $courier) {
            $settings[$courier] = array_merge(['enabled' => 0], $settings[$courier] ?? []);
        }

        return $settings;
    }

    /**
     * Couriers that are switched on and have their keys filled in.
     */
    public function enabledCouriers($business)
    {
        $enabled = [];
        foreach ($this->settings($business) as $courier => $s) {
            if (! empty($s['enabled']) && $this->isConfigured($courier, $s)) {
                $enabled[$courier] = self::COURIERS[$courier];
            }
        }

        return $enabled;
    }

    public function isConfigured($courier, array $s)
    {
        switch ($courier) {
            case 'steadfast':
                return ! empty($s['api_key']) && ! empty($s['secret_key']);
            case 'pathao':
                return ! empty($s['client_id']) && ! empty($s['client_secret']) && ! empty($s['username']) && ! empty($s['password']);
            case 'redx':
                return ! empty($s['access_token']);
        }

        return false;
    }

    /**
     * 01XXXXXXXXX, the format all three couriers accept. Returns null when it is not a BD mobile.
     */
    public function normalizePhone($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (preg_match('/^(?:880|0)?(1[3-9]\d{8})$/', $digits, $m)) {
            return '0'.$m[1];
        }

        return null;
    }

    /* ------------------------------------------------------------------ booking */

    /**
     * Books a parcel for a sale and stores the booking.
     *
     * $data: recipient_name, recipient_phone, recipient_address, cod_amount, item_description, note,
     *        weight (kg), and per courier: store_id, delivery_type (pathao), delivery_area_id,
     *        delivery_area (redx), parcel_value (redx)
     */
    public function book(Business $business, Transaction $transaction, $courier, array $data, $user_id = null)
    {
        $settings = $this->settings($business);
        if (empty(self::COURIERS[$courier]) || empty($settings[$courier]['enabled']) || ! $this->isConfigured($courier, $settings[$courier])) {
            throw new \RuntimeException(__('courier.not_configured', ['courier' => self::COURIERS[$courier] ?? $courier]));
        }
        $s = $settings[$courier];

        $phone = $this->normalizePhone($data['recipient_phone'] ?? '');
        if (empty($phone)) {
            throw new \RuntimeException(__('courier.invalid_phone'));
        }

        $previous = CourierBooking::where('transaction_id', $transaction->id)->count();
        $merchant_order_id = $transaction->invoice_no.($previous > 0 ? '-'.($previous + 1) : '');
        $cod = round(max(0, (float) ($data['cod_amount'] ?? 0)), 2);
        $weight = max(0.1, (float) ($data['weight'] ?? ($s['default_weight'] ?? 0.5)));

        switch ($courier) {
            case 'steadfast':
                $payload = array_filter([
                    'invoice' => $merchant_order_id,
                    'recipient_name' => $data['recipient_name'],
                    'recipient_phone' => $phone,
                    'recipient_address' => $data['recipient_address'],
                    'cod_amount' => $cod,
                    'item_description' => $data['item_description'] ?? null,
                    'note' => $data['note'] ?? null,
                ], function ($v) {
                    return $v !== null && $v !== '';
                });
                $res = $this->steadfast($s, 'post', '/create_order', $payload);
                $consignment = $res['consignment'] ?? [];
                $result = [
                    'consignment_id' => $consignment['consignment_id'] ?? null,
                    'tracking_code' => $consignment['tracking_code'] ?? null,
                    'status' => $consignment['status'] ?? 'in_review',
                    'delivery_fee' => null,
                ];
                break;

            case 'pathao':
                $store_id = (int) ($data['store_id'] ?? ($s['store_id'] ?? 0));
                if (empty($store_id)) {
                    throw new \RuntimeException(__('courier.pathao_store_required'));
                }
                $payload = array_filter([
                    'store_id' => $store_id,
                    'merchant_order_id' => $merchant_order_id,
                    'recipient_name' => $data['recipient_name'],
                    'recipient_phone' => $phone,
                    'recipient_address' => $data['recipient_address'],
                    'delivery_type' => (int) ($data['delivery_type'] ?? 48),
                    'item_type' => 2,
                    'item_quantity' => max(1, (int) ($data['item_quantity'] ?? 1)),
                    'item_weight' => min(10, max(0.5, $weight)),
                    'amount_to_collect' => (int) round($cod),
                    'item_description' => $data['item_description'] ?? null,
                    'special_instruction' => $data['note'] ?? null,
                ], function ($v) {
                    return $v !== null && $v !== '';
                });
                $payload['amount_to_collect'] = (int) round($cod);
                $res = $this->pathao($business->id, $s, 'post', 'aladdin/api/v1/orders', $payload);
                $d = $res['data'] ?? [];
                $result = [
                    'consignment_id' => $d['consignment_id'] ?? null,
                    'tracking_code' => $d['consignment_id'] ?? null,
                    'status' => $d['order_status'] ?? 'Pending',
                    'delivery_fee' => $d['delivery_fee'] ?? null,
                ];
                break;

            case 'redx':
                if (empty($data['delivery_area_id'])) {
                    throw new \RuntimeException(__('courier.redx_area_required'));
                }
                $payload = array_filter([
                    'customer_name' => $data['recipient_name'],
                    'customer_phone' => $phone,
                    'delivery_area' => (string) ($data['delivery_area'] ?? ''),
                    'delivery_area_id' => (int) $data['delivery_area_id'],
                    'customer_address' => $data['recipient_address'],
                    'merchant_invoice_id' => $merchant_order_id,
                    'cash_collection_amount' => (string) $cod,
                    'parcel_weight' => (int) round($weight * 1000), // grams
                    'instruction' => $data['note'] ?? null,
                    'value' => (int) round((float) ($data['parcel_value'] ?? $transaction->final_total)),
                    'pickup_store_id' => ! empty($s['pickup_store_id']) ? (int) $s['pickup_store_id'] : null,
                ], function ($v) {
                    return $v !== null && $v !== '';
                });
                $res = $this->redx($s, 'post', '/parcel', $payload);
                $tracking = $this->findValue($res, ['tracking_id', 'trackingId', 'tracking_code']);
                $result = [
                    'consignment_id' => $tracking,
                    'tracking_code' => $tracking,
                    'status' => $this->findValue($res, ['status']) ?: 'pickup-pending',
                    'delivery_fee' => $this->findValue($res, ['delivery_charge', 'charge']),
                ];
                break;
        }

        if (empty($result['consignment_id'])) {
            throw new \RuntimeException(__('courier.no_consignment', ['courier' => self::COURIERS[$courier]]));
        }

        $booking = CourierBooking::create([
            'business_id' => $business->id,
            'transaction_id' => $transaction->id,
            'courier' => $courier,
            'merchant_order_id' => $merchant_order_id,
            'consignment_id' => (string) $result['consignment_id'],
            'tracking_code' => $result['tracking_code'] ? (string) $result['tracking_code'] : null,
            'status' => $result['status'],
            'cod_amount' => $cod,
            'delivery_fee' => is_numeric($result['delivery_fee']) ? $result['delivery_fee'] : null,
            'recipient_name' => $data['recipient_name'],
            'recipient_phone' => $phone,
            'recipient_address' => $data['recipient_address'],
            'request' => $payload,
            'response' => $res,
            'status_checked_at' => now(),
            'created_by' => $user_id,
        ]);

        // the parcel is with the courier now
        if (empty($transaction->shipping_status) || in_array($transaction->shipping_status, ['ordered', 'packed', 'cancelled'])) {
            $transaction->shipping_status = 'shipped';
        }
        if (empty($transaction->shipping_address)) {
            $transaction->shipping_address = $data['recipient_address'];
        }
        $transaction->save();

        return $booking;
    }

    /**
     * Asks the courier for the latest status and mirrors final states on the sale.
     */
    public function refresh(CourierBooking $booking)
    {
        $business = Business::find($booking->business_id);
        $s = $this->settings($business)[$booking->courier] ?? [];
        if (! $this->isConfigured($booking->courier, $s)) {
            throw new \RuntimeException(__('courier.not_configured', ['courier' => self::COURIERS[$booking->courier] ?? $booking->courier]));
        }

        switch ($booking->courier) {
            case 'steadfast':
                $res = $this->steadfast($s, 'get', '/status_by_cid/'.rawurlencode($booking->consignment_id));
                $status = $res['delivery_status'] ?? null;
                break;
            case 'pathao':
                $res = $this->pathao($business->id, $s, 'get', 'aladdin/api/v1/orders/'.rawurlencode($booking->consignment_id).'/info');
                $status = $res['data']['order_status_slug'] ?? ($res['data']['order_status'] ?? null);
                break;
            case 'redx':
                $res = $this->redx($s, 'get', '/parcel/info/'.rawurlencode($booking->consignment_id));
                $status = $this->findValue($res, ['status']);
                break;
            default:
                $status = null;
        }

        if (! empty($status)) {
            $booking->status = (string) $status;
        }
        $booking->status_checked_at = now();

        $state = $this->statusState($booking->status);
        $booking->is_final = $state !== null;
        $booking->save();

        if ($state !== null) {
            $transaction = Transaction::find($booking->transaction_id);
            $latest = CourierBooking::latestFor($booking->transaction_id);
            // only the newest booking of a sale decides its shipping status
            if (! empty($transaction) && ! empty($latest) && $latest->id == $booking->id && $transaction->shipping_status != $state) {
                $transaction->shipping_status = $state;
                $transaction->save();
            }
        }

        return $booking;
    }

    /**
     * 'delivered', 'cancelled' or null while the parcel is still on its way.
     */
    public function statusState($status)
    {
        $s = strtolower(trim(preg_replace('/[\s\-]+/', '_', (string) $status)));
        if (in_array($s, self::FINAL_DELIVERED)) {
            return 'delivered';
        }
        if (in_array($s, self::FINAL_CANCELLED)) {
            return 'cancelled';
        }

        return null;
    }

    /**
     * Readable status: "partial_delivered" -> "Partial delivered".
     */
    public function statusLabel($status)
    {
        $s = trim(str_replace(['_', '-'], ' ', (string) $status));

        return $s === '' ? '' : ucfirst(strtolower($s));
    }

    /* ------------------------------------------------------------------ helpers for the settings page */

    public function testConnection(Business $business, $courier, array $s)
    {
        switch ($courier) {
            case 'steadfast':
                $res = $this->steadfast($s, 'get', '/get_balance');

                return __('courier.connected_balance', ['amount' => $res['current_balance'] ?? '0']);
            case 'pathao':
                Cache::forget($this->pathaoTokenKey($business->id, $s));
                $stores = $this->pathaoStores($business->id, $s);

                return __('courier.connected_stores', ['count' => count($stores)]);
            case 'redx':
                $areas = $this->redxAreas($s);

                return __('courier.connected_areas', ['count' => count($areas)]);
        }

        return '';
    }

    /**
     * [store_id => "name — address"]
     */
    public function pathaoStores($business_id, array $s)
    {
        $res = $this->pathao($business_id, $s, 'get', 'aladdin/api/v1/stores?page=1');
        $stores = [];
        foreach (($res['data']['data'] ?? []) as $store) {
            if (! empty($store['store_id'])) {
                $stores[$store['store_id']] = trim(preg_replace('/\s+/u', ' ', ($store['store_name'] ?? '').' — '.($store['store_address'] ?? '')), ' —');
            }
        }

        return $stores;
    }

    /**
     * [['id' => .., 'name' => ..], ...] cached for a day.
     */
    public function redxAreas(array $s)
    {
        $key = 'courier:redx_areas:'.md5(($s['access_token'] ?? '').(! empty($s['sandbox']) ? 's' : 'p'));

        return Cache::remember($key, 86400, function () use ($s) {
            $res = $this->redx($s, 'get', '/areas');
            $list = $this->findList($res);
            $areas = [];
            foreach ($list as $a) {
                if (is_array($a) && isset($a['id']) && isset($a['name'])) {
                    $label = $a['name'];
                    foreach (['post_code', 'district_name', 'division_name'] as $extra) {
                        if (! empty($a[$extra])) {
                            $label .= ', '.$a[$extra];
                            break;
                        }
                    }
                    $areas[] = ['id' => $a['id'], 'name' => $a['name'], 'label' => $label];
                }
            }

            return $areas;
        });
    }

    /* ------------------------------------------------------------------ HTTP */

    protected function steadfast(array $s, $method, $path, array $body = [])
    {
        $request = Http::timeout(config('courier.timeout', 30))
            ->acceptJson()
            ->withHeaders(['Api-Key' => $s['api_key'] ?? '', 'Secret-Key' => $s['secret_key'] ?? '']);
        $url = rtrim(config('courier.steadfast.base_url'), '/').$path;

        $res = $this->send($request, $method, $url, $body, 'Steadfast');
        if (isset($res['status']) && is_numeric($res['status']) && (int) $res['status'] >= 400) {
            throw new \RuntimeException('Steadfast: '.$this->errorText($res));
        }

        return $res;
    }

    protected function pathao($business_id, array $s, $method, $path, array $body = [])
    {
        $base = rtrim(! empty($s['sandbox']) ? config('courier.pathao.sandbox_url') : config('courier.pathao.base_url'), '/');
        $key = $this->pathaoTokenKey($business_id, $s);

        $token = Cache::get($key);
        if (empty($token)) {
            $auth = $this->send(Http::timeout(config('courier.timeout', 30))->acceptJson(), 'post', $base.'/aladdin/api/v1/issue-token', [
                'client_id' => $s['client_id'] ?? '',
                'client_secret' => $s['client_secret'] ?? '',
                'username' => $s['username'] ?? '',
                'password' => $s['password'] ?? '',
                'grant_type' => 'password',
            ], 'Pathao');
            if (empty($auth['access_token'])) {
                throw new \RuntimeException('Pathao: '.__('courier.login_failed'));
            }
            $token = $auth['access_token'];
            $ttl = min(30 * 86400, max(60, (int) ($auth['expires_in'] ?? 3600) - 300));
            Cache::put($key, $token, $ttl);
        }

        $request = Http::timeout(config('courier.timeout', 30))->acceptJson()->withToken($token);
        try {
            $res = $this->send($request, $method, $base.'/'.ltrim($path, '/'), $body, 'Pathao');
        } catch (\RuntimeException $e) {
            if ($e->getCode() == 401) {
                Cache::forget($key);
            }
            throw $e;
        }
        if (($res['type'] ?? '') === 'error') {
            throw new \RuntimeException('Pathao: '.$this->errorText($res));
        }

        return $res;
    }

    protected function redx(array $s, $method, $path, array $body = [])
    {
        $base = rtrim(! empty($s['sandbox']) ? config('courier.redx.sandbox_url') : config('courier.redx.base_url'), '/');
        $token = trim((string) ($s['access_token'] ?? ''));
        $token = stripos($token, 'bearer ') === 0 ? $token : 'Bearer '.$token;

        $request = Http::timeout(config('courier.timeout', 30))->acceptJson()->withHeaders(['API-ACCESS-TOKEN' => $token]);

        return $this->send($request, $method, $base.$path, $body, 'RedX');
    }

    public function pathaoTokenKey($business_id, array $s)
    {
        return 'courier:pathao_token:'.$business_id.':'.md5(($s['client_id'] ?? '').($s['username'] ?? '').(! empty($s['sandbox']) ? 's' : 'p'));
    }

    protected function send($request, $method, $url, array $body, $label)
    {
        try {
            $response = $method === 'get' ? $request->get($url) : $request->post($url, $body);
        } catch (\Throwable $e) {
            throw new \RuntimeException($label.': '.__('courier.unreachable'));
        }

        $json = $response->json();
        if (! $response->successful()) {
            $msg = is_array($json) ? $this->errorText($json) : '';
            if ($response->status() == 401 || $response->status() == 403) {
                $msg = __('courier.auth_failed').($msg ? ' ('.$msg.')' : '');
            }
            throw new \RuntimeException($label.': '.($msg ?: 'HTTP '.$response->status()), $response->status());
        }

        return is_array($json) ? $json : [];
    }

    /**
     * Joins "message" and field errors ({"errors": {"field": ["text"]}}) into one line.
     */
    protected function errorText(array $res)
    {
        $parts = [];
        if (! empty($res['errors']) && is_array($res['errors'])) {
            array_walk_recursive($res['errors'], function ($v) use (&$parts) {
                if (is_scalar($v) && $v !== '') {
                    $parts[] = trim((string) $v);
                }
            });
        }
        if (empty($parts) && ! empty($res['message']) && is_scalar($res['message'])) {
            $parts[] = (string) $res['message'];
        }
        if (empty($parts) && ! empty($res['error']) && is_scalar($res['error'])) {
            $parts[] = (string) $res['error'];
        }

        return implode(' ', array_unique($parts));
    }

    /**
     * First scalar value of any of $keys, searched depth-first (response shapes differ by version).
     */
    protected function findValue($data, array $keys)
    {
        if (! is_array($data)) {
            return null;
        }
        foreach ($keys as $k) {
            if (isset($data[$k]) && is_scalar($data[$k]) && $data[$k] !== '') {
                return $data[$k];
            }
        }
        foreach ($data as $v) {
            if (is_array($v)) {
                $found = $this->findValue($v, $keys);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * First list of records in a response ({"areas": [...]}, {"data": [...]} or a bare list).
     */
    protected function findList($data)
    {
        if (! is_array($data)) {
            return [];
        }
        if (array_is_list($data) && isset($data[0]) && is_array($data[0])) {
            return $data;
        }
        foreach ($data as $v) {
            $list = $this->findList($v);
            if (! empty($list)) {
                return $list;
            }
        }

        return [];
    }
}
