<?php

namespace Modules\Superadmin\Http\Controllers;

use App\Utils\BusinessUtil;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Utils\FeeUtil;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Routing\Controller;

class SuperadminSubscriptionsController extends BaseController
{
    protected $businessUtil;

    /**
     * Constructor
     *
     * @param  BusinessUtil  $businessUtil
     * @return void
     */
    public function __construct(BusinessUtil $businessUtil)
    {
        $this->businessUtil = $businessUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }


        if (request()->ajax()) {
            $superadmin_subscription = Subscription::join('business', 'subscriptions.business_id', '=', 'business.id')
                ->join('packages', 'subscriptions.package_id', '=', 'packages.id')
                ->select('business.name as business_name', 'packages.name as package_name', 'subscriptions.status',
                 'subscriptions.created_at', 'subscriptions.start_date', 'subscriptions.trial_end_date', 'subscriptions.end_date', 'subscriptions.coupon_code','subscriptions.original_price', 'subscriptions.package_price', 'subscriptions.paid_via', 'subscriptions.payment_transaction_id', 'subscriptions.id', 'subscriptions.business_id');

            if(!empty(request()->input('status'))) {
                $superadmin_subscription->where('subscriptions.status', request()->input('status'));
            }
            if(!empty(request()->input('package_id'))) {
                $superadmin_subscription->where('packages.id', request()->input('package_id'));
            }

            if (!empty(request()->start_date) && !empty(request()->end_date)) {
                $start = request()->start_date;
                $end =  request()->end_date;
                $superadmin_subscription->whereDate('subscriptions.created_at', '>=', $start)
                    ->whereDate('subscriptions.created_at', '<=', $end);
            }
            
            return DataTables::of($superadmin_subscription)
                        ->addColumn(
                            'action',
                            '<div class="sc-row-actions"><button data-href ="{{action(\'\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@edit\',[$id])}}" class="sc-btn sc-btn--sm change_status" data-toggle="modal" data-target="#statusModal">
                            @lang( "superadmin::lang.status")
                            </button> <button data-href ="{{action(\'\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@editSubscription\',["id" => $id])}}" class="sc-btn sc-btn--sm btn-modal" data-container=".view_modal">
                            @lang( "messages.edit")
                            </button></div>'
                        )
                        ->editColumn('business_name', function ($r) {
                            return '<a class="sc-shop" href="'.url('superadmin/business/'.$r->business_id).'">'.e($r->business_name).'</a>';
                        })
                        ->editColumn('created_at', function ($r) {
                            return FeeUtil::date($r->created_at);
                        })
                        ->editColumn('trial_end_date', function ($r) {
                            return FeeUtil::date($r->trial_end_date);
                        })
                        ->editColumn('start_date', function ($r) {
                            return FeeUtil::date($r->start_date);
                        })
                        ->editColumn('end_date', function ($r) {
                            return FeeUtil::date($r->end_date);
                        })
                        ->editColumn('status', function ($r) {
                            $tone = ['approved' => 'active', 'waiting' => 'expiring'][$r->status] ?? 'expired';

                            return '<span class="sc-chip sc-chip--'.$tone.'">'.__('superadmin::lang.'.$r->status).'</span>';
                        })
                        ->editColumn('package_price', function ($r) {
                            return '<span class="sc-num">'.FeeUtil::money($r->package_price).'</span>';
                        })
                        ->editColumn('original_price', function ($r) {
                            return '<span class="sc-num">'.FeeUtil::money($r->original_price).'</span>';
                        })
                        ->editColumn('paid_via', function ($r) {
                            return e(FeeUtil::methodLabel($r->paid_via));
                        })
                        ->removeColumn('id')
                        ->removeColumn('business_id')
                        ->rawColumns([0, 2, 8, 9, 12])
                        ->make(false);
        }

        $packages = Package::listPackages()->pluck('name', 'id');

        $subscription_statuses = [
            'approved' => __('superadmin::lang.approved'),
            'waiting' => __('superadmin::lang.waiting'),
            'declined' => __('superadmin::lang.declined'),
        ];

        return view('superadmin::superadmin_subscription.index')
                    ->with(compact('packages', 'subscription_statuses'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }
        $business_id = request()->input('business_id');
        $row = app(FeeUtil::class)->subscriber($business_id);
        abort_if(empty($row), 404);
        $packages = Package::active()->orderBy('sort_order')->get();
        $methods = FeeUtil::methods();
        // a renewal starts the day after the current plan ends
        $next_start = Subscription::end_date($business_id)->toDateString();

        return view('superadmin::superadmin_subscription.add_subscription')
              ->with(compact('packages', 'business_id', 'methods', 'row', 'next_start'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $data = $request->validate(['business_id' => 'required|exists:business,id'] + $this->planRules($request), ['received.max' => __('superadmin::saas.err_received')]);

        // two plans may not cover the same day: only the first would ever count
        $clash = Subscription::where('business_id', $data['business_id'])->approved()
            ->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->first();
        if ($clash) {
            return back()->with('status', ['success' => 0, 'msg' => __('superadmin::saas.plan_overlaps', ['from' => FeeUtil::date($clash->start_date), 'to' => FeeUtil::date($clash->end_date)])]);
        }

        try {
            DB::beginTransaction();

            $this->givePlan($data['business_id'], $data);

            DB::commit();

            $output = ['success' => 1,
                'msg' => __('superadmin::saas.renewed', ['date' => FeeUtil::date($data['end_date'])]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return back()->with('status', $output);
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show()
    {
        return view('superadmin::show');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $status = Subscription::package_subscription_status();
            $subscription = Subscription::find($id);

            return view('superadmin::superadmin_subscription.edit')
                        ->with(compact('subscription', 'status'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $input = $request->only(['status', 'payment_transaction_id']);

                $subscriptions = Subscription::findOrFail($id);

                if ($subscriptions->status != 'approved' && empty($subscriptions->start_date) && $input['status'] == 'approved') {
                    $dates = $this->_get_package_dates($subscriptions->business_id, $subscriptions->package);
                    $subscriptions->start_date = $dates['start'];
                    $subscriptions->end_date = $dates['end'];
                    $subscriptions->trial_end_date = $dates['trial'];
                }

                //Read before the change, so the hook only fires on the transition.
                $was_approved = $subscriptions->status == 'approved';

                $subscriptions->status = $input['status'];
                $subscriptions->payment_transaction_id = $input['payment_transaction_id'];
                if ($request->filled('package_price')) {
                    $subscriptions->package_price = max(0, (float) $request->input('package_price'));
                }
                $subscriptions->save();
                SaasActivity::add('plan_status', $subscriptions->business_id, ['status' => $subscriptions->status]);

                if (! $was_approved && $subscriptions->status == 'approved') {
                    // approving means the money has arrived, unless told otherwise
                    if (! $request->boolean('fee_not_received')) {
                        app(\Modules\Superadmin\Utils\FeeUtil::class)->settle($subscriptions, auth()->id());
                    } else {
                        $subscriptions->update(['payment_due_date' => $subscriptions->start_date]);
                    }
                    app(\App\Utils\ModuleUtil::class)->getModuleData('after_subscription_approved', ['subscription' => $subscriptions]);
                }

                $output = ['success' => true,
                    'msg' => __('superadmin::lang.subcription_updated_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy()
    {
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function editSubscription($id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $subscription = Subscription::find($id);

            return view('superadmin::superadmin_subscription.edit_date_modal')
                        ->with(compact('subscription'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function updateSubscription(Request $request)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $input = $request->only(['start_date', 'end_date', 'trial_end_date']);

                $subscription = Subscription::findOrFail($request->input('subscription_id'));

                $subscription->start_date = ! empty($input['start_date']) ? $this->businessUtil->uf_date($input['start_date']) : null;
                $subscription->end_date = ! empty($input['end_date']) ? $this->businessUtil->uf_date($input['end_date']) : null;
                $subscription->trial_end_date = ! empty($input['trial_end_date']) ? $this->businessUtil->uf_date($input['trial_end_date']) : null;
                $subscription->save();
                SaasActivity::add('plan_dates', $subscription->business_id, ['from' => optional($subscription->start_date)->toDateString(), 'until' => optional($subscription->end_date)->toDateString()]);

                $output = ['success' => true,
                    'msg' => __('superadmin::lang.subcription_updated_success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }
}
