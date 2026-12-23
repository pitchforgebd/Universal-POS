<?php

namespace App\Http\Controllers;

use App\CourierSettlement;
use App\Utils\CourierSettlementUtil;
use App\Utils\CourierUtil;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;

/**
 * Courier payouts: records the cash-on-delivery money a courier pays the shop.
 */
class CourierSettlementController extends Controller
{
    // parcels shown at once; the oldest come first, so the rest appear after these are settled
    protected const MAX_ROWS = 300;

    protected $settlementUtil;

    protected $courierUtil;

    protected $moduleUtil;

    public function __construct(CourierSettlementUtil $settlementUtil, CourierUtil $courierUtil, ModuleUtil $moduleUtil)
    {
        $this->settlementUtil = $settlementUtil;
        $this->courierUtil = $courierUtil;
        $this->moduleUtil = $moduleUtil;
    }

    protected function authorizePayments()
    {
        if (! auth()->user()->can('sell.payments')) {
            abort(403, 'Unauthorized action.');
        }

        return request()->session()->get('user.business_id');
    }

    public function index()
    {
        $business_id = $this->authorizePayments();
        $locations = auth()->user()->permitted_locations();

        $summary = [];
        foreach ($this->settlementUtil->pendingQuery($business_id, $locations)->get(['id', 'courier', 'status', 'cod_amount']) as $b) {
            $state = $this->courierUtil->statusState($b->status) ?: 'moving';
            $summary[$b->courier] = $summary[$b->courier] ?? ['delivered' => 0, 'delivered_cod' => 0, 'cancelled' => 0, 'moving' => 0];
            $summary[$b->courier][$state]++;
            if ($state === 'delivered') {
                $summary[$b->courier]['delivered_cod'] += $b->cod_amount;
            }
        }

        $settlements = CourierSettlement::where('business_id', $business_id)
            ->when($locations !== 'all', function ($q) use ($locations) {
                // only payouts whose sales are all in the user's locations
                $q->whereDoesntHave('bookings.transaction', function ($t) use ($locations) {
                    $t->whereNotIn('location_id', $locations);
                });
            })
            ->withCount('bookings')->latest('settled_on')->latest('id')->paginate(25);
        $payment_types = $this->paymentTypes($business_id);

        return view('courier.settlements', compact('summary', 'settlements', 'payment_types'));
    }

    public function create(Request $request, $courier)
    {
        $business_id = $this->authorizePayments();
        abort_if(empty(CourierUtil::COURIERS[$courier]), 404);

        $show_all = $request->boolean('all');
        $pending = $this->settlementUtil->pendingQuery($business_id, auth()->user()->permitted_locations())
            ->where('courier', $courier)
            ->with(['transaction.contact'])->orderBy('id')->get();

        $bookings = $pending->map(function ($b) {
            $b->state = $this->courierUtil->statusState($b->status);

            return $b;
        })->filter(function ($b) use ($show_all) {
            return $show_all || $b->state !== null;
        });
        $hidden = $pending->count() - $bookings->count();
        $truncated = $bookings->count() > self::MAX_ROWS;
        $bookings = $bookings->take(self::MAX_ROWS)->each(function ($b) {
            $b->due = $this->settlementUtil->due($b->transaction);
            // a cancelled parcel brings no cash, only its return charge
            $b->suggested = $b->state === 'cancelled' ? 0 : min((float) $b->cod_amount, $b->due);
        });

        $payment_types = $this->paymentTypes($business_id);
        $accounts = $this->moduleUtil->accountsDropdown($business_id, true);
        $courier_name = CourierUtil::COURIERS[$courier];
        $courierUtil = $this->courierUtil;

        return view('courier.settle', compact('courier', 'courier_name', 'bookings', 'hidden', 'show_all', 'truncated',
            'payment_types', 'accounts', 'courierUtil'));
    }

    public function store(Request $request, $courier)
    {
        $business_id = $this->authorizePayments();
        abort_if(empty(CourierUtil::COURIERS[$courier]), 404);

        if (! $this->moduleUtil->isSubscribed($business_id)) {
            return $this->moduleUtil->expiredResponse(action([self::class, 'index']));
        }

        $accounts = $this->moduleUtil->accountsDropdown($business_id, false);
        $accounts = is_array($accounts) ? $accounts : $accounts->toArray();
        $request->validate([
            'rows' => 'required|array|max:'.self::MAX_ROWS,
            'rows.*.collected' => 'required|numeric|min:0',
            'rows.*.fee' => 'nullable|numeric|min:0',
            'other_charge' => 'nullable|numeric|min:0',
            'settled_on' => 'required|string',
            'method' => 'required|in:'.implode(',', array_keys($this->paymentTypes($business_id))),
            'account_id' => 'nullable|in:'.implode(',', array_keys($accounts)),
            'reference' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:500',
        ], ['rows.required' => __('courier.settle_none_selected')]);

        $rows = [];
        $charges = (float) $request->input('other_charge');
        foreach ($request->input('rows') as $id => $row) {
            $rows[(int) $id] = ['collected' => $row['collected'], 'fee' => $row['fee'] ?? 0];
            $charges += (float) ($row['fee'] ?? 0);
        }

        try {
            if ($charges > 0 && ! auth()->user()->can('expense.add')) {
                throw new \RuntimeException(__('courier.settle_need_expense'));
            }

            $date = $this->moduleUtil->uf_date($request->input('settled_on'));
            $settlement = $this->settlementUtil->settle($business_id, $courier, $rows, [
                'reference' => trim((string) $request->input('reference')) ?: null,
                'settled_on' => $date.' '.now()->format('H:i:s'),
                'method' => $request->input('method'),
                'account_id' => $request->input('account_id') ?: null,
                'other_charge' => $request->input('other_charge') ?: 0,
                'note' => $request->input('note'),
            ], auth()->id(), auth()->user()->permitted_locations());

            $request->session()->flash('status', ['success' => 1, 'msg' => __('courier.settle_saved', ['count' => count($rows)])]);

            return ['success' => true, 'redirect' => action([self::class, 'index']), 'id' => $settlement->id];
        } catch (\RuntimeException $e) {
            if ($e instanceof \PDOException) {
                throw $e; // database errors are RuntimeExceptions too: never show SQL
            }

            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    public function show($id)
    {
        $settlement = $this->findSettlement($this->authorizePayments(), $id);
        $settlement->load('bookings.transaction.contact');
        $payment_types = $this->paymentTypes($settlement->business_id);

        return view('courier.settlement_show', compact('settlement', 'payment_types'));
    }

    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! auth()->user()->can('delete_sell_payment')) {
            abort(403, 'Unauthorized action.');
        }
        $settlement = $this->findSettlement($business_id, $id);
        if (! empty($settlement->expense_ids) && ! auth()->user()->can('expense.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $this->settlementUtil->undo($settlement);

        return ['success' => true, 'msg' => __('courier.settle_undone')];
    }

    protected function findSettlement($business_id, $id)
    {
        $settlement = CourierSettlement::where('business_id', $business_id)->findOrFail($id);
        $locations = auth()->user()->permitted_locations();
        if ($locations !== 'all' && $settlement->bookings()->whereHas('transaction', function ($q) use ($locations) {
            $q->whereNotIn('location_id', $locations);
        })->exists()) {
            abort(403, 'Unauthorized action.');
        }

        return $settlement;
    }

    protected function paymentTypes($business_id)
    {
        return $this->moduleUtil->payment_types(null, false, $business_id, true);
    }
}
