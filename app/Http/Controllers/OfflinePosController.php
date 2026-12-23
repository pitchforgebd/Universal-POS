<?php

namespace App\Http\Controllers;

use App\Business;
use App\BusinessLocation;
use App\OfflineSale;
use App\TaxRate;
use App\Transaction;
use App\Utils\CashRegisterUtil;
use App\Utils\ContactUtil;
use App\Utils\OfflinePosUtil;
use App\Variation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Offline POS: a cash-only selling screen that works without internet. Sales wait on the device
 * and are saved here through the normal POS once the connection is back.
 */
class OfflinePosController extends Controller
{
    protected $offlineUtil;

    protected $cashRegisterUtil;

    protected $contactUtil;

    // sale created by the request being handled, see saveSale()
    protected $created = null;

    public function __construct(OfflinePosUtil $offlineUtil, CashRegisterUtil $cashRegisterUtil, ContactUtil $contactUtil)
    {
        $this->offlineUtil = $offlineUtil;
        $this->cashRegisterUtil = $cashRegisterUtil;
        $this->contactUtil = $contactUtil;
    }

    protected function authorizeSelling()
    {
        if (! auth()->user()->can('sell.create')) {
            abort(403, 'Unauthorized action.');
        }

        return request()->session()->get('user.business_id');
    }

    /**
     * The screen itself. The browser keeps a copy, so nothing in it may be personal or secret.
     */
    public function index()
    {
        $this->authorizeSelling();

        return view('sale_pos.offline');
    }

    /**
     * Everything the screen needs to sell on its own.
     */
    public function data()
    {
        $business_id = $this->authorizeSelling();
        $business = Business::findOrFail($business_id);

        $location = null;
        if ($this->cashRegisterUtil->countOpenedRegister() > 0) {
            $register = $this->cashRegisterUtil->getCurrentCashRegister(auth()->id());
            $location = ! empty($register->location_id) ? BusinessLocation::where('business_id', $business_id)->find($register->location_id) : null;
        }
        if (empty($location)) {
            $location = BusinessLocation::where('business_id', $business_id)->active()
                ->when(auth()->user()->permitted_locations() !== 'all', function ($q) {
                    $q->whereIn('id', auth()->user()->permitted_locations());
                })->firstOrFail();
        }

        return [
            'token' => csrf_token(),
            'user' => ['id' => auth()->id(), 'name' => trim(auth()->user()->first_name.' '.auth()->user()->last_name), 'business_id' => $business_id],
            'shop' => $this->offlineUtil->shop($business, $location),
            'products' => $this->offlineUtil->products($business, $location),
        ];
    }

    /**
     * Fresh token for sending; also proves the server is reachable and who is signed in.
     */
    public function ping()
    {
        return ['token' => csrf_token(), 'user_id' => auth()->id(), 'business_id' => request()->session()->get('user.business_id')];
    }

    public function sync(Request $request)
    {
        $business_id = $this->authorizeSelling();
        $data = $request->validate([
            'uuid' => 'required|uuid',
            'user_id' => 'required|integer',
            'receipt_no' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-]+$/'],
            'sold_at' => 'required|integer|min:1',
            'location_id' => 'required|integer',
            'tax_id' => 'nullable|integer',
            'discount_type' => 'required|in:fixed,percentage',
            'discount_amount' => 'required|numeric|min:0',
            'rounding' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'tendered' => 'required|numeric|gte:total',
            'items' => 'required|array|min:1|max:300',
            'items.*.id' => 'required|integer',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.item_tax' => 'required|numeric',
            'items.*.tax_id' => 'nullable|integer',
            'items.*.discount_id' => 'nullable|integer',
            'items.*.discount_type' => 'required|in:fixed,percentage',
            'items.*.discount_amount' => 'required|numeric|min:0',
        ]);

        // the sale belongs to the cashier (and cash register) that took the money
        if ((int) $data['user_id'] !== (int) auth()->id()) {
            return $this->failed(__('offline.wrong_user'));
        }

        try {
            // the uuid row and the sale are saved together or not at all; a second copy of the
            // same sale waits here on the unique key and then finds the first one
            $sale = DB::transaction(function () use ($data, $business_id) {
                $sale = OfflineSale::create([
                    'uuid' => $data['uuid'],
                    'business_id' => $business_id,
                    'user_id' => auth()->id(),
                    'receipt_no' => $data['receipt_no'],
                    'sold_at' => $this->soldAt($data['sold_at']),
                ]);
                $sale->update(['transaction_id' => $this->saveSale($data, $business_id, $sale->sold_at)->id]);

                return $sale;
            });
        } catch (\Illuminate\Database\QueryException $e) {
            $sale = OfflineSale::where('uuid', $data['uuid'])->where('business_id', $business_id)->first();
            if (empty($sale)) {
                \Log::emergency('Offline sale: '.$e->getMessage());

                return $this->failed(__('messages.something_went_wrong'));
            }
        } catch (\RuntimeException $e) {
            return $this->failed($e->getMessage());
        }

        return ['success' => true, 'invoice_no' => Transaction::where('id', $sale->transaction_id)->value('invoice_no')];
    }

    protected function failed($msg)
    {
        return ['success' => false, 'msg' => $msg];
    }

    /**
     * Device clocks can be wrong: a sale is never dated in the future.
     */
    protected function soldAt($milliseconds)
    {
        $at = \Carbon::createFromTimestamp(intdiv((int) $milliseconds, 1000), config('app.timezone'));

        return $at->isFuture() ? \Carbon::now() : $at;
    }

    /**
     * Saves the sale with SellPosController::store, exactly as if it was rung up on the normal
     * POS, so stock, cash register, VAT, points and accounting all follow the same rules.
     */
    protected function saveSale(array $data, $business_id, $sold_at)
    {
        $location = BusinessLocation::where('business_id', $business_id)->find($data['location_id']);
        $permitted = auth()->user()->permitted_locations();
        if (empty($location) || ($permitted !== 'all' && ! in_array($location->id, $permitted))) {
            throw new \RuntimeException(__('offline.bad_location'));
        }
        if ($this->cashRegisterUtil->countOpenedRegister() == 0) {
            throw new \RuntimeException(__('offline.open_register'));
        }

        $variations = Variation::with('product')->whereIn('id', array_column($data['items'], 'id'))->get()->keyBy('id');
        $tax_ids = TaxRate::where('business_id', $business_id)->pluck('amount', 'id');

        $products = [];
        $subtotal = 0;
        foreach (array_values($data['items']) as $i => $item) {
            $product = $variations[$item['id']]->product ?? null;
            if (empty($product) || $product->business_id != $business_id || $product->type == 'combo') {
                throw new \RuntimeException(__('offline.product_gone'));
            }
            $subtotal += $item['qty'] * $item['price'];
            $products[$i + 1] = [
                'product_type' => $product->type,
                'product_id' => $product->id,
                'variation_id' => $item['id'],
                'enable_stock' => $product->enable_stock,
                'product_unit_id' => $product->unit_id,
                'base_unit_multiplier' => 1,
                'quantity' => $this->number($item['qty']),
                'unit_price' => $this->number($item['unit_price']),
                'unit_price_inc_tax' => $this->number($item['price']),
                'item_tax' => $this->number($item['item_tax']),
                'tax_id' => $tax_ids->has($item['tax_id'] ?? 0) ? $item['tax_id'] : null,
                'line_discount_type' => $item['discount_type'],
                'line_discount_amount' => $this->number($item['discount_amount']),
                'discount_id' => $item['discount_id'] ?? null,
            ];
        }

        // the amount the customer paid must follow from the lines
        $discount = $data['discount_type'] == 'fixed' ? $data['discount_amount'] : $subtotal * $data['discount_amount'] / 100;
        $tax_id = $tax_ids->has($data['tax_id'] ?? 0) ? $data['tax_id'] : null;
        $exact = ($subtotal - $discount) * (1 + ($tax_id ? $tax_ids[$tax_id] : 0) / 100);
        if (abs($exact - $data['total']) > max(0.02, $data['rounding'] / 2 + 0.01)) {
            throw new \RuntimeException(__('offline.total_mismatch'));
        }

        $date = $this->contactUtil->format_date($sold_at->toDateTimeString(), true);
        $walk_in = $this->contactUtil->getWalkInCustomer($business_id);
        $input = [
            'status' => 'final',
            'location_id' => $location->id,
            'contact_id' => $walk_in['id'],
            'transaction_date' => $date,
            'products' => $products,
            'discount_type' => $data['discount_type'],
            'discount_amount' => $this->number($data['discount_amount']),
            'tax_rate_id' => $tax_id,
            'final_total' => $this->number($data['total']),
            'round_off_amount' => $data['rounding'] > 0 ? round($data['total'] - $exact, 4) : 0,
            'change_return' => $this->number($data['tendered'] - $data['total']),
            'payment' => [['method' => 'cash', 'amount' => $this->number($data['tendered']), 'paid_on' => $date]],
            'price_group' => $location->selling_price_group_id ?: 0,
            'staff_note' => __('offline.staff_note', ['receipt' => $data['receipt_no']]),
        ];

        $request = Request::create('/pos', 'POST', $input);
        $request->setLaravelSession(request()->session());
        $request->setUserResolver(request()->getUserResolver());

        $this->created = null;
        Transaction::created(function ($transaction) {
            if ($transaction->type == 'sell' && empty($this->created)) {
                $this->created = $transaction;
            }
        });
        $output = app(SellPosController::class)->store($request);

        if (! is_array($output) || empty($output['success']) || empty($this->created)) {
            throw new \RuntimeException(is_array($output) && ! empty($output['msg']) ? $output['msg'] : __('messages.something_went_wrong'));
        }

        return $this->created;
    }

    /**
     * The POS reads numbers the way the shop writes them (e.g. "1,5").
     */
    protected function number($value)
    {
        return str_replace('.', session('currency')['decimal_separator'] ?? '.', (string) round((float) $value, 4));
    }
}
