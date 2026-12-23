<?php

namespace Modules\Superadmin\Http\Controllers;

use App\System;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Entities\SubscriptionPayment;
use Modules\Superadmin\Utils\FeeUtil;
use Modules\Superadmin\Utils\SmsUtil;
use Yajra\DataTables\Facades\DataTables;

/**
 * Fee collection: who owes money, money received, receipts and reminders.
 */
class FeesController extends BaseController
{
    protected $feeUtil;

    public function __construct(FeeUtil $feeUtil)
    {
        $this->feeUtil = $feeUtil;
        $this->middleware(function ($request, $next) {
            if (! auth()->user()->can('superadmin')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

    public function index()
    {
        $today = Carbon::today();
        $rows = $this->feeUtil->subscribers()->where('is_active', 1)
            ->where(function ($q) {
                $q->where('due', '>', 0)->orWhereNull('end_date')->orWhere('days_left', '<=', 30);
            })->orderByRaw('COALESCE(days_left, -9999) ASC')->get();

        $due = $rows->filter(function ($r) {
            return $r->due > 0;
        })->sortBy('due_date')->values();
        $ended = $rows->filter(function ($r) {
            return $r->end_date === null || $r->days_left < 0;
        })->values();
        $ending = $rows->filter(function ($r) {
            return $r->end_date !== null && $r->days_left >= 0 && $r->days_left <= 30;
        })->values();

        $summary = $this->feeUtil->summary();
        $collected_today = $this->feeUtil->collected($today->toDateString(), $today->toDateString());
        $collected_month = $this->feeUtil->collected($today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString());
        $collected_year = $this->feeUtil->collected($today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString());

        return view('superadmin::fees.index')->with(compact('due', 'ended', 'ending', 'summary', 'collected_today', 'collected_month', 'collected_year'));
    }

    /** Money received, for the "Received" tab. */
    public function payments(Request $request)
    {
        $q = SubscriptionPayment::leftJoin('business as b', 'b.id', '=', 'subscription_payments.business_id')
            ->leftJoin('users as u', 'u.id', '=', 'subscription_payments.created_by')
            ->select('subscription_payments.*', 'b.name as business_name', DB::raw("TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) as receiver_name"));
        if ($request->filled('from') && $request->filled('to')) {
            $q->whereBetween('paid_on', [$request->from, $request->to]);
        }

        return DataTables::of($q)
            ->editColumn('paid_on', function ($r) {
                return FeeUtil::date($r->paid_on);
            })
            ->editColumn('business_name', function ($r) {
                return '<a href="'.url('superadmin/business/'.$r->business_id).'">'.e($r->business_name).'</a>';
            })
            ->editColumn('amount', function ($r) {
                return '<span class="sc-num">'.FeeUtil::money($r->amount).'</span>';
            })
            ->editColumn('method', function ($r) {
                return e(FeeUtil::methodLabel($r->method));
            })
            ->addColumn('action', function ($r) {
                return view('superadmin::fees.payment_actions', ['p' => $r])->render();
            })
            ->filterColumn('business_name', function ($query, $k) {
                $query->where('b.name', 'like', "%{$k}%");
            })
            ->filterColumn('receiver_name', function ($query, $k) {
                $query->where('u.first_name', 'like', "%{$k}%");
            })
            ->rawColumns(['business_name', 'amount', 'action'])
            ->make(true);
    }

    /** "Receive fee" window for one subscriber. */
    public function create($business_id)
    {
        $row = $this->feeUtil->subscriber($business_id);
        abort_if(empty($row), 404);
        $open = $this->feeUtil->openSubscriptions($business_id)->map(function ($s) {
            $s->due = $this->feeUtil->dueOn($s);
            $parts = $this->feeUtil->installments($s);
            $s->parts = $parts->count();
            // with instalments, offer what has come up so far, or else the next part
            $up = $parts->filter(function ($p) {
                return $p->left > 0 && $p->due_date->lte(today());
            });
            $s->ask = $parts->isEmpty() ? $s->due : ($up->isNotEmpty() ? round($up->sum('left'), 2) : (float) optional($parts->firstWhere('left', '>', 0))->left);

            return $s;
        });
        $methods = FeeUtil::methods();

        return view('superadmin::fees.receive_modal')->with(compact('row', 'open', 'methods'));
    }

    public function store(Request $request, $business_id)
    {
        $data = $request->validate([
            'subscription_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:'.implode(',', FeeUtil::METHODS),
            'reference' => 'nullable|string|max:191',
            'paid_on' => 'required|date|before_or_equal:today',
            'payment_due_date' => 'nullable|date',
            'note' => 'nullable|string|max:1000',
        ]);

        $error = null;
        $payment = DB::transaction(function () use ($data, $business_id, &$error) {
            // locked so two people cannot take the same due twice
            $subscription = Subscription::where('business_id', $business_id)->approved()->lockForUpdate()->findOrFail($data['subscription_id']);
            $due = $this->feeUtil->dueOn($subscription);
            if (round($data['amount'], 2) > $due) {
                $error = __('superadmin::saas.amount_over_due', ['due' => FeeUtil::money($due)]);

                return null;
            }
            $payment = $this->feeUtil->recordPayment($subscription, $data['amount'], $data['method'], $data['reference'] ?? null, $data['paid_on'], $data['note'] ?? null, auth()->id());
            if (! empty($data['payment_due_date']) && ! $subscription->installments()->exists()) {
                $subscription->update(['payment_due_date' => $data['payment_due_date']]);
            }

            return $payment;
        });

        if ($error) {
            return back()->with('status', ['success' => 0, 'msg' => $error]);
        }

        SaasActivity::add('fee_received', $business_id, ['amount' => $payment->amount, 'method' => $payment->method]);

        return back()->with('status', ['success' => 1, 'msg' => __('superadmin::saas.fee_received', ['amount' => FeeUtil::money($payment->amount)])]);
    }

    /** Takes back a payment entered by mistake; the amount becomes due again. */
    public function destroy($id)
    {
        $payment = SubscriptionPayment::findOrFail($id);
        activity()->performedOn($payment)->causedBy(auth()->user())
            ->withProperties($payment->only(['business_id', 'subscription_id', 'amount', 'method', 'reference', 'paid_on']))
            ->log('subscription_payment_deleted');
        $payment->delete();
        $this->feeUtil->syncDueDate($payment->subscription);
        SaasActivity::add('payment_removed', $payment->business_id, ['amount' => $payment->amount, 'method' => $payment->method]);

        return back()->with('status', ['success' => 1, 'msg' => __('superadmin::saas.payment_removed')]);
    }

    public function receipt($id)
    {
        $payment = SubscriptionPayment::with(['business.owner', 'subscription', 'receiver'])->findOrFail($id);
        $due = $this->feeUtil->dueOn($payment->subscription);
        $issuer = System::whereIn('key', ['invoice_business_name', 'support_phone', 'email'])->pluck('value', 'key');

        return view('superadmin::fees.receipt')->with(compact('payment', 'due', 'issuer'));
    }

    /** Sends the bell notification (and email when set up) now. */
    public function remind($business_id)
    {
        $row = $this->feeUtil->subscriber($business_id);
        abort_if(empty($row), 404);
        $ok = $this->feeUtil->remind($row);
        if ($ok) {
            SaasActivity::add('reminded', $business_id);
        }

        return back()->with('status', [
            'success' => $ok ? 1 : 0,
            'msg' => $ok ? __('superadmin::saas.reminder_sent', ['shop' => $row->name]) : __('superadmin::saas.nothing_to_remind'),
        ]);
    }

    /** Sends an SMS reminder now, whatever the automatic setting is. */
    public function sms($business_id)
    {
        $row = $this->feeUtil->subscriber($business_id);
        abort_if(empty($row), 404);
        $log = $this->feeUtil->remindBySms($row);
        if (empty($log)) {
            return back()->with('status', ['success' => 0, 'msg' => __('superadmin::saas.nothing_to_remind')]);
        }
        if ($log->ok) {
            SaasActivity::add('sms_sent', $business_id, ['mobile' => $log->mobile]);
        }

        return back()->with('status', [
            'success' => $log->ok ? 1 : 0,
            'msg' => $log->ok ? __('superadmin::saas.sms_sent_to', ['mobile' => $log->mobile]) : __('superadmin::saas.sms_failed', ['answer' => e($log->answer)]),
        ]);
    }

    /** Window to split what is still owed into monthly parts. */
    public function installments($business_id, $subscription_id)
    {
        $subscription = Subscription::where('business_id', $business_id)->approved()->findOrFail($subscription_id);
        $due = $this->feeUtil->dueOn($subscription);

        return view('superadmin::fees.installments_modal')->with(compact('subscription', 'due'));
    }

    public function saveInstallments(Request $request, $business_id, $subscription_id)
    {
        $data = $request->validate(['installments' => 'required|integer|min:1|max:24', 'first_installment' => 'required|date']);
        $subscription = Subscription::where('business_id', $business_id)->approved()->findOrFail($subscription_id);
        DB::transaction(function () use ($subscription, $data) {
            $this->feeUtil->setInstallments($subscription, $data['installments'], $data['first_installment']);
        });
        SaasActivity::add('installments_set', $business_id, ['parts' => $data['installments']]);

        return back()->with('status', ['success' => 1, 'msg' => __('superadmin::saas.installments_saved')]);
    }
}
