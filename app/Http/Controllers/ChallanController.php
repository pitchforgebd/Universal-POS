<?php

namespace App\Http\Controllers;

use App\Business;
use App\BusinessLocation;
use App\Challan;
use App\Transaction;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Delivery challans (চালান): the paper that goes with the goods. No prices, no effect on stock.
 * The VAT invoice (Mushak-6.3) is separate: it is an invoice layout.
 */
class ChallanController extends Controller
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    /** Who may work with challans: people who can print invoices and can see sales or shipments. */
    public static function allowed()
    {
        $user = auth()->user();

        return $user->can('print_invoice') && ($user->hasRole('Admin#'.session('user.business_id')) || $user->hasAnyPermission([
            'sell.view', 'direct_sell.view', 'direct_sell.access', 'view_own_sell_only', 'view_commission_agent_sell',
            'access_shipping', 'access_own_shipping', 'access_commission_agent_shipping',
        ]));
    }

    protected function authorizeChallan()
    {
        abort_unless(self::allowed(), 403, 'Unauthorized action.');

        return request()->session()->get('user.business_id');
    }

    protected function canDelete()
    {
        return auth()->user()->can('sell.delete') || auth()->user()->can('direct_sell.delete');
    }

    /** Final sales this user may see (own locations; own sales only where that is their permission). */
    protected function sales($business_id)
    {
        $user = auth()->user();
        $query = Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'sell')->where('transactions.status', 'final');

        $locations = $user->permitted_locations();
        if ($locations !== 'all') {
            $query->whereIn('transactions.location_id', $locations);
        }
        if (! $user->can('sell.view') && ! $user->can('direct_sell.view') && ! $user->can('access_shipping')) {
            $query->where(function ($q) use ($user) {
                $q->where('transactions.created_by', $user->id)
                    ->orWhere('transactions.commission_agent', $user->id)
                    ->orWhere('transactions.delivery_person', $user->id);
            });
        }

        return $query;
    }

    protected function findChallan($business_id, $id)
    {
        return Challan::where('business_id', $business_id)
            ->whereIn('transaction_id', $this->sales($business_id)->select('transactions.id'))
            ->findOrFail($id);
    }

    public function index(Request $request)
    {
        $business_id = $this->authorizeChallan();

        if ($request->ajax()) {
            $can_delete = $this->canDelete();
            $challans = $this->sales($business_id)
                ->join('challans', 'challans.transaction_id', '=', 'transactions.id')
                ->leftJoin('contacts', 'contacts.id', '=', 'transactions.contact_id')
                ->leftJoin('business_locations as bl', 'bl.id', '=', 'transactions.location_id')
                ->select('challans.*', 'transactions.invoice_no', 'bl.name as location_name', 'contacts.name as customer_name',
                    'contacts.supplier_business_name');

            if ($request->filled('location_id')) {
                $challans->where('transactions.location_id', $request->input('location_id'));
            }
            if ($request->input('status') === 'delivered') {
                $challans->whereNotNull('challans.delivered_at');
            } elseif ($request->input('status') === 'pending') {
                $challans->whereNull('challans.delivered_at');
            }
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $challans->whereBetween('challans.challan_date', [$request->input('start_date'), $request->input('end_date')]);
            }

            return DataTables::of($challans)
                ->editColumn('challan_date', function ($row) {
                    return \Carbon::parse($row->challan_date)->format(session('business.date_format'));
                })
                ->editColumn('invoice_no', function ($row) {
                    return '<a href="#" class="btn-modal" data-container=".view_modal" data-href="'
                        .action([SellController::class, 'show'], [$row->transaction_id]).'">'.e($row->invoice_no).'</a>';
                })
                ->editColumn('customer_name', function ($row) {
                    return e(implode(', ', array_filter([$row->supplier_business_name, $row->customer_name])));
                })
                ->editColumn('delivery_address', function ($row) {
                    return e(implode(' · ', array_filter([$row->receiver_name, $row->receiver_phone])))
                        .($row->delivery_address ? '<br><small class="text-muted">'.nl2br(e($row->delivery_address)).'</small>' : '');
                })
                ->editColumn('vehicle_no', function ($row) {
                    return e($row->vehicle_no)
                        .($row->driver_name || $row->driver_phone
                            ? '<br><small class="text-muted">'.e(implode(' · ', array_filter([$row->driver_name, $row->driver_phone]))).'</small>' : '');
                })
                ->editColumn('delivered_at', function ($row) {
                    return $row->delivered_at
                        ? '<span class="label bg-green">'.e(__('challan.delivered')).'</span><br><small class="text-muted">'
                            .\Carbon::parse($row->delivered_at)->format(session('business.date_format')).'</small>'
                        : '<span class="label bg-yellow">'.e(__('challan.pending')).'</span>';
                })
                ->addColumn('action', function ($row) use ($can_delete) {
                    return view('challan.partials.actions', compact('row', 'can_delete'))->render();
                })
                ->filterColumn('customer_name', function ($q, $keyword) {
                    $q->where(function ($w) use ($keyword) {
                        $w->where('contacts.name', 'like', "%{$keyword}%")->orWhere('contacts.supplier_business_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('delivery_address', function ($q, $keyword) {
                    $q->where(function ($w) use ($keyword) {
                        $w->where('challans.receiver_name', 'like', "%{$keyword}%")->orWhere('challans.receiver_phone', 'like', "%{$keyword}%")
                            ->orWhere('challans.delivery_address', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['invoice_no', 'customer_name', 'delivery_address', 'vehicle_no', 'delivered_at', 'action'])
                ->make(true);
        }

        $locations = BusinessLocation::forDropdown($business_id);

        return view('challan.index', compact('locations'));
    }

    /** Invoice search for "New challan": recent final sales that have no challan yet. */
    public function searchSales(Request $request)
    {
        $business_id = $this->authorizeChallan();
        $term = trim((string) $request->input('q'));

        $sales = $this->sales($business_id)
            ->leftJoin('contacts', 'contacts.id', '=', 'transactions.contact_id')
            ->leftJoin('challans', 'challans.transaction_id', '=', 'transactions.id')
            ->whereNull('challans.id')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($w) use ($term) {
                    $w->where('transactions.invoice_no', 'like', "%{$term}%")->orWhere('contacts.name', 'like', "%{$term}%")
                        ->orWhere('contacts.supplier_business_name', 'like', "%{$term}%")->orWhere('contacts.mobile', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('transactions.transaction_date')->limit(20)
            ->get(['transactions.id', 'transactions.invoice_no', 'transactions.transaction_date', 'contacts.name', 'contacts.supplier_business_name']);

        return ['results' => $sales->map(function ($s) {
            return ['id' => $s->id, 'text' => implode(' · ', array_filter([
                $s->invoice_no, $s->supplier_business_name ?: $s->name, \Carbon::parse($s->transaction_date)->format(session('business.date_format')),
            ]))];
        })];
    }

    /** The form for a sale: a new challan, or the one it already has. */
    public function form($transaction_id)
    {
        $business_id = $this->authorizeChallan();
        $sale = $this->sales($business_id)->with(['contact'])->findOrFail($transaction_id);
        $challan = Challan::where('business_id', $business_id)->where('transaction_id', $sale->id)->first();

        if (empty($challan)) {
            $contact = $sale->contact;
            $walk_in = ! empty($contact) && $contact->is_default;
            $challan = new Challan([
                'challan_date' => now()->toDateString(),
                'receiver_name' => $sale->delivered_to ?: ($walk_in ? '' : ($contact->name ?? '')),
                'receiver_phone' => $walk_in ? '' : ($contact->mobile ?? ''),
                'delivery_address' => $sale->shipping_address ?: implode(', ', array_filter([
                    $contact->address_line_1 ?? null, $contact->address_line_2 ?? null, $contact->city ?? null, $contact->state ?? null,
                ])),
            ]);
        }

        return view('challan.form', compact('sale', 'challan'));
    }

    public function save(Request $request, $transaction_id)
    {
        $business_id = $this->authorizeChallan();
        $data = $request->validate([
            'receiver_name' => 'nullable|string|max:150',
            'receiver_phone' => 'nullable|string|max:40',
            'delivery_address' => 'nullable|string|max:500',
            'vehicle_no' => 'nullable|string|max:60',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:40',
            'note' => 'nullable|string|max:500',
            'challan_date' => 'required|date_format:'.session('business.date_format'),
        ]);
        $data['challan_date'] = $this->moduleUtil->uf_date($data['challan_date']);
        $sale = $this->sales($business_id)->findOrFail($transaction_id);

        if (! $this->moduleUtil->isSubscribed($business_id)) {
            return $this->moduleUtil->expiredResponse();
        }

        $challan = DB::transaction(function () use ($business_id, $sale, $data) {
            // one shop at a time, so two users never get the same number or two challans for one sale
            $business = Business::whereKey($business_id)->lockForUpdate()->first();
            $challan = Challan::where('transaction_id', $sale->id)->first();
            if (! empty($challan)) {
                $challan->update($data);

                return $challan;
            }

            return Challan::create($data + [
                'business_id' => $business_id,
                'transaction_id' => $sale->id,
                'challan_no' => $this->nextNumber($business),
                'created_by' => auth()->id(),
            ]);
        });

        return ['success' => 1, 'msg' => __('challan.saved', ['no' => $challan->challan_no]),
            'print_url' => action([self::class, 'print'], [$challan->id])];
    }

    /** CH-0001, CH-0002 ... per shop. A deleted number is not used again. */
    protected function nextNumber(Business $business)
    {
        $prefix = $business->ref_no_prefixes['challan'] ?? '';
        $prefix = trim((string) $prefix) !== '' ? trim($prefix) : 'CH-';
        do {
            $number = $prefix.str_pad($this->moduleUtil->setAndGetReferenceCount('challan', $business->id), 4, '0', STR_PAD_LEFT);
        } while (Challan::where('business_id', $business->id)->where('challan_no', $number)->exists());

        return $number;
    }

    /** Answers the app's a.print-invoice links. ?copies=2 adds the office copy. */
    public function print(Request $request, $id)
    {
        $business_id = $this->authorizeChallan();
        $challan = $this->findChallan($business_id, $id);
        $sale = Transaction::with(['contact', 'location'])->findOrFail($challan->transaction_id);
        $business = Business::findOrFail($business_id);

        $lines = $this->lines($sale);
        $totals = [];
        foreach ($lines as $line) {
            $totals[$line['unit']] = ($totals[$line['unit']] ?? 0) + $line['qty'];
        }
        $number = function ($n) {
            $n = round((float) $n, 4);

            return Util::sessionNumber($n, floor($n) == $n ? 0 : session('business.quantity_precision', 2));
        };
        $copies = $request->input('copies') == 2 ? ['customer', 'office'] : ['customer'];

        $html = view('challan.print', compact('challan', 'sale', 'business', 'lines', 'totals', 'number', 'copies'))->render();

        return ['success' => 1, 'receipt' => ['html_content' => $html, 'print_title' => $challan->challan_no]];
    }

    /** What was sold, in the unit it was sold in. Parts of a combo are not listed on their own. */
    protected function lines(Transaction $sale)
    {
        return $sale->sell_lines()->whereNull('parent_sell_line_id')
            ->with(['product.unit', 'variations.product_variation', 'sub_unit', 'lot_details', 'modifiers.variations'])->get()
            ->map(function ($l) {
                $product = $l->product;
                $variation = '';
                if (! empty($product) && $product->type === 'variable' && ! empty($l->variations)) {
                    $variation = trim(($l->variations->product_variation->name ?? '').' '.$l->variations->name);
                }
                $multiplier = ! empty($l->sub_unit) ? (float) $l->sub_unit->base_unit_multiplier : 0;

                return [
                    'name' => trim(($product->name ?? '').($variation !== '' ? ' - '.$variation : '')),
                    'sku' => $l->variations->sub_sku ?? ($product->sku ?? ''),
                    'lot' => $l->lot_details->lot_number ?? '',
                    'note' => implode(', ', array_filter(array_merge(
                        $l->modifiers->map(function ($m) { return $m->variations->name ?? ''; })->all(), [(string) $l->sell_line_note]))),
                    'qty' => $multiplier > 0 ? $l->quantity / $multiplier : (float) $l->quantity,
                    'unit' => $multiplier > 0 ? $l->sub_unit->short_name : ($product->unit->short_name ?? ''),
                ];
            });
    }

    public function toggleDelivered($id)
    {
        $challan = $this->findChallan($this->authorizeChallan(), $id);
        $challan->delivered_at = $challan->delivered_at ? null : now();
        $challan->save();

        return ['success' => 1, 'msg' => __($challan->delivered_at ? 'challan.marked_delivered' : 'challan.marked_pending', ['no' => $challan->challan_no])];
    }

    public function destroy($id)
    {
        $business_id = $this->authorizeChallan();
        abort_unless($this->canDelete(), 403, 'Unauthorized action.');
        $challan = $this->findChallan($business_id, $id);
        $challan->delete();

        return ['success' => 1, 'msg' => __('challan.deleted', ['no' => $challan->challan_no])];
    }
}
