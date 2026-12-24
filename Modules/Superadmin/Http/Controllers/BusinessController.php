<?php

namespace Modules\Superadmin\Http\Controllers;

use App\Business;
use App\Product;
use App\Transaction;
use App\User;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use App\Utils\SaasAccess;
use App\VariationLocationDetails;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\SaasNote;
use Modules\Superadmin\Entities\SaasTicket;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Entities\SubscriptionPayment;
use Modules\Superadmin\Notifications\PasswordUpdateNotification;
use Modules\Superadmin\Utils\FeeUtil;
use Modules\Superadmin\Utils\SetupGuide;
use Modules\Superadmin\Utils\SmsUtil;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\Facades\DataTables;

class BusinessController extends BaseController
{
    protected $businessUtil;

    protected $moduleUtil;

    protected $feeUtil;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(BusinessUtil $businessUtil, ModuleUtil $moduleUtil, FeeUtil $feeUtil)
    {
        $this->feeUtil = $feeUtil;
        $this->businessUtil = $businessUtil;
        $this->moduleUtil = $moduleUtil;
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

        $status = request()->input('status');
        if (request()->ajax()) {
            $q = $this->feeUtil->subscribers();
            if (in_array($status, ['active', 'expiring', 'expired', 'none', 'inactive'])) {
                $q->where('status', $status);
            } elseif ($status == 'due') {
                $q->where('due', '>', 0);
            } elseif ($status == 'trial') {
                $q->where('on_trial', 1)->whereIn('status', ['active', 'expiring']);
            } elseif ($status == 'waiting') {
                $q->where('waiting_count', '>', 0);
            }
            if (request()->filled('package_id')) {
                $q->where('package_id', request()->package_id);
            }
            $this->filterTransactionDate($q, request()->no_transaction_since, '=');

            return Datatables::of($q)
                ->editColumn('name', function ($r) {
                    return '<a class="sc-shop" href="'.url('superadmin/business/'.$r->id).'">'.e($r->name).'</a><span class="sc-sub">'.e($r->owner_name).' · '.e($r->username).'</span>';
                })
                ->editColumn('mobile', function ($r) {
                    return e($r->mobile).($r->city ? '<span class="sc-sub">'.e($r->city).'</span>' : '');
                })
                ->editColumn('package_name', function ($r) {
                    return $r->package_name ? e($r->package_name).'<span class="sc-sub">'.FeeUtil::money($r->package_price).'</span>' : '<span class="sc-sub">'.__('superadmin::saas.no_package').'</span>';
                })
                ->editColumn('end_date', function ($r) {
                    return view('superadmin::business.partials.valid_until', compact('r'))->render();
                })
                ->editColumn('due', function ($r) {
                    return $r->due > 0 ? view('superadmin::fees.due_cell', compact('r'))->render() : '<span class="sc-sub">'.__('superadmin::saas.nothing_due').'</span>';
                })
                ->editColumn('status', function ($r) {
                    return view('superadmin::business.partials.status_chip', ['status' => $r->status, 'trial' => $r->on_trial && $r->days_left >= 0])->render();
                })
                ->editColumn('created_at', function ($r) {
                    return FeeUtil::date($r->created_at);
                })
                ->addColumn('action', function ($r) {
                    return view('superadmin::business.partials.row_actions', ['r' => $r, 'wa' => FeeUtil::whatsappLink($r->mobile, $this->feeUtil->reminderText($r))])->render();
                })
                ->filterColumn('name', function ($query, $k) {
                    $query->where(function ($w) use ($k) {
                        $w->where('name', 'like', "%{$k}%")->orWhere('owner_name', 'like', "%{$k}%")
                            ->orWhere('username', 'like', "%{$k}%")->orWhere('owner_email', 'like', "%{$k}%");
                    });
                })
                ->filterColumn('mobile', function ($query, $k) {
                    $query->where(function ($w) use ($k) {
                        $w->where('mobile', 'like', "%{$k}%")->orWhere('city', 'like', "%{$k}%");
                    });
                })
                ->removeColumn('owner_email')
                ->rawColumns(['name', 'mobile', 'package_name', 'end_date', 'due', 'status', 'action'])
                ->make(true);
        }

        $summary = $this->feeUtil->summary();
        $packages = Package::orderBy('sort_order')->pluck('name', 'id');
        $quiet = [
            'this_week' => __('superadmin::saas.no_sales_7_days'),
            'this_month' => __('superadmin::saas.no_sales_this_month'),
            'last_month' => __('superadmin::saas.no_sales_since_last_month'),
        ];

        return view('superadmin::business.index')->with(compact('summary', 'packages', 'quiet', 'status'));
    }

    private function filterTransactionDate($query, $filter, $operator)
    {
        if ($filter == 'today') {
            $today = \Carbon::today()->format('Y-m-d');
            $query->whereRaw("(SELECT COUNT(id) FROM transactions as t WHERE t.business_id = subs.id AND DATE(t.transaction_date) = '$today') $operator 0");
        } elseif ($filter == 'yesterday') {
            $yesterday = \Carbon::yesterday()->format('Y-m-d');
            $query->whereRaw("(SELECT COUNT(id) FROM transactions as t WHERE t.business_id = subs.id AND DATE(t.transaction_date) >= '$yesterday') $operator 0");
        } elseif ($filter == 'this_week') {
            $this_week = \Carbon::today()->subDays(7)->format('Y-m-d');
            $query->whereRaw("(SELECT COUNT(id) FROM transactions as t WHERE t.business_id = subs.id AND DATE(t.transaction_date) >= '$this_week') $operator 0");
        } elseif ($filter == 'this_month') {
            $this_month = \Carbon::today()->firstOfMonth()->format('Y-m-d');
            $query->whereRaw("(SELECT COUNT(id) FROM transactions as t WHERE t.business_id = subs.id AND DATE(t.transaction_date) >= '$this_month') $operator 0");
        } elseif ($filter == 'last_month') {
            $last_month = \Carbon::today()->subDays(30)->firstOfMonth()->format('Y-m-d');
            $query->whereRaw("(SELECT COUNT(id) FROM transactions as t WHERE t.business_id = subs.id AND DATE(t.transaction_date) >= '$last_month') $operator 0");
        } elseif ($filter == 'this_year') {
            $this_year = \Carbon::today()->firstOfYear()->format('Y-m-d');
            $query->whereRaw("(SELECT COUNT(id) FROM transactions as t WHERE t.business_id = subs.id AND DATE(t.transaction_date) >= '$this_year') $operator 0");
        } elseif ($filter == 'last_year') {
            $last_year = \Carbon::today()->subYear()->firstOfYear()->format('Y-m-d');
            $query->whereRaw("(SELECT COUNT(id) FROM transactions as t WHERE t.business_id = subs.id AND DATE(t.transaction_date) >= '$last_year') $operator 0");
        }

        return $query;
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

        $business = null;
        $packages = Package::active()->orderBy('sort_order')->get();
        $methods = FeeUtil::methods();
        $districts = config('superadmin.districts');
        $languages = $this->languages();

        return view('superadmin::business.create')->with(compact('business', 'packages', 'methods', 'districts', 'languages') + ['features' => array_keys(self::FEATURES), 'features_on' => $this->featuresOn(null)]);
    }

    /** Features that stay hidden in a shop until they are switched on: name => where the switch is kept. */
    const FEATURES = [
        'account' => 'modules', 'purchase_order' => 'common:enable_purchase_order', 'purchase_requisition' => 'common:enable_purchase_requisition',
        'sales_order' => 'pos:enable_sales_order', 'expiry' => 'column:enable_product_expiry', 'lot' => 'column:enable_lot_number',
        'subscription' => 'modules', 'types_of_service' => 'modules', 'booking' => 'modules', 'tables' => 'modules',
        'service_staff' => 'modules', 'kitchen' => 'modules', 'modifiers' => 'modules',
    ];

    protected function featuresOn($business)
    {
        if (empty($business)) {
            return ['account', 'purchase_order', 'sales_order'];
        }
        $pos = json_decode((string) $business->pos_settings, true) ?: [];

        return array_values(array_filter(array_keys(self::FEATURES), function ($f) use ($business, $pos) {
            [$kind, $key] = explode(':', self::FEATURES[$f].':');
            switch ($kind) {
                case 'modules': return in_array($f, (array) $business->enabled_modules);
                case 'common': return ! empty($business->common_settings[$key]);
                case 'pos': return ! empty($pos[$key]);
                default: return ! empty($business->$key);
            }
        }));
    }

    protected function saveFeatures($business, array $on)
    {
        $modules = (array) $business->enabled_modules;
        $common = (array) $business->common_settings;
        $pos = json_decode((string) $business->pos_settings, true) ?: $this->businessUtil->defaultPosSettings();
        foreach (self::FEATURES as $f => $where) {
            [$kind, $key] = explode(':', $where.':');
            $yes = in_array($f, $on);
            if ($kind == 'modules') {
                $modules = array_diff($modules, [$f]);
                if ($yes) {
                    $modules[] = $f;
                }
            } elseif ($kind == 'common') {
                $common[$key] = $yes ? 1 : 0;
            } elseif ($kind == 'pos') {
                $pos[$key] = $yes ? 1 : 0;
            } else {
                $business->$key = $yes ? 1 : 0;
            }
        }
        $business->enabled_modules = array_values($modules);
        $business->common_settings = $common;
        $business->pos_settings = json_encode($pos);
        $business->save();
    }

    protected function languages()
    {
        return array_map(function ($l) {
            return $l['full_name'];
        }, config('constants.langs'));
    }

    /** Rules shared by "add subscriber" and "edit subscriber". */
    protected function shopRules($owner_id = null)
    {
        return [
            'name' => 'required|string|max:191',
            'owner_name' => 'required|string|max:191',
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9০-৯+\-\s]{6,20}$/u'],
            'email' => 'nullable|email|max:191',
            'username' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9._@-]+$/', 'not_in:'.implode(',', SaasAccess::ownerUsernames()), Rule::unique('users', 'username')->ignore($owner_id)],
            'language' => ['required', Rule::in(array_keys(config('constants.langs')))],
            'bin' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:7',
            'features' => 'nullable|array',
            'features.*' => Rule::in(array_keys(self::FEATURES)),
        ];
    }

    protected function shopMessages()
    {
        return [
            'mobile.regex' => __('superadmin::saas.err_mobile'),
            'username.regex' => __('superadmin::saas.err_username'),
            'username.not_in' => __('superadmin::saas.err_username_taken'),
            'username.unique' => __('superadmin::saas.err_username_taken'),
            'received.max' => __('superadmin::saas.err_received'),
        ];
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

        $data = $request->validate($this->shopRules() + [
            'password' => 'required|string|min:8|max:100',
        ] + $this->planRules($request), $this->shopMessages());

        // two shops added in the same second block each other in the database, so they take turns
        $turn = \Cache::lock('add-shop', 60);
        try {
            $turn->block(30);
            DB::beginTransaction();

            $user = User::create_user([
                'surname' => null,
                'first_name' => $data['owner_name'],
                'last_name' => null,
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'language' => $data['language'],
            ]);

            // currency, date format, year start and payment methods get the Bangladesh defaults in createNewBusiness()
            $business = $this->businessUtil->createNewBusiness([
                'name' => $data['name'],
                'owner_id' => $user->id,
                'start_date' => $data['start_date'],
                'currency_id' => \App\Currency::where('code', 'BDT')->value('id') ?: \App\System::getProperty('app_currency_id'),
                'time_zone' => 'Asia/Dhaka',
                'accounting_method' => 'fifo',
                'tax_label_1' => 'BIN',
                'tax_number_1' => $data['bin'] ?? null,
                'enabled_modules' => ['purchases', 'add_sale', 'pos_sale', 'stock_transfers', 'stock_adjustment', 'expenses'],
                'created_by' => auth()->id(),
            ]);

            $this->saveFeatures($business, $data['features'] ?? []);
            $user->business_id = $business->id;
            $user->contact_number = $data['mobile'];
            $user->save();

            $this->businessUtil->newBusinessDefaultResources($business->id, $user->id);
            $location = $this->businessUtil->addLocation($business->id, [
                'name' => $data['name'],
                'landmark' => $data['address'] ?? '',
                'city' => $data['city'] ?? '',
                'state' => $data['state'] ?? '',
                'zip_code' => $data['zip_code'] ?? '',
                'country' => 'Bangladesh',
                'mobile' => $data['mobile'],
            ]);
            Permission::create(['name' => 'location.'.$location->id]);

            SaasActivity::add('shop_added', $business);
            $this->givePlan($business->id, $data);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return back()->with('status', ['success' => 0, 'msg' => __('messages.something_went_wrong')])->withInput($request->except('password'));
        } finally {
            $turn->release();
        }

        //Module function to be called after after business is created
        if (config('app.env') != 'demo') {
            $this->moduleUtil->getModuleData('after_business_created', ['business' => $business]);
        }

        // shown once on the next page so it can be handed to the shop
        return redirect('superadmin/business/'.$business->id)->with('new_login', [
            'username' => $data['username'],
            'password' => $data['password'],
        ]);
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show($business_id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business = Business::with(['currency', 'locations', 'owner'])->findOrFail($business_id);
        $row = $this->feeUtil->subscriber($business_id); // null for the platform owner's own business
        $created_by = ! empty($business->created_by) ? User::find($business->created_by) : null;

        $subscriptions = Subscription::where('business_id', $business_id)->with(['package', 'created_user'])
            ->orderByDesc('start_date')->orderByDesc('id')->get()
            ->map(function ($s) {
                $s->paid = $this->feeUtil->paidOn($s->id);
                $s->due = $this->feeUtil->dueOn($s);

                return $s;
            });
        $current = $row && $row->subscription_id ? $subscriptions->firstWhere('id', $row->subscription_id) : null;
        $payments = SubscriptionPayment::where('business_id', $business_id)->with('receiver')->orderByDesc('paid_on')->orderByDesc('id')->get();

        $since = \Carbon::today()->subDays(30);
        $sales = Transaction::where('business_id', $business_id)->where('type', 'sell')->where('status', 'final');
        $usage = [
            'locations' => $business->locations->count(),
            'users' => User::where('business_id', $business_id)->where('is_cmmsn_agnt', 0)->whereNotNull('username')->count(),
            'products' => Product::where('business_id', $business_id)->where('type', '!=', 'modifier')->count(),
            'invoices' => (clone $sales)->where('transaction_date', '>=', $since)->count(),
            'last_sale' => (clone $sales)->max('transaction_date'),
        ];
        $installments = $current ? $this->feeUtil->installments($current) : collect();
        $notes = SaasNote::where('business_id', $business_id)->with('author')->orderByRaw('done_at IS NULL AND follow_up_on IS NOT NULL DESC')->orderByDesc('id')->limit(30)->get();
        $tickets = auth()->user()->can('saas.support') ? SaasTicket::where('business_id', $business_id)->orderByDesc('last_message_at')->limit(5)->get() : collect();
        $guide = $row && $business->created_at->gt(now()->subDays(SetupGuide::DAYS)) ? SetupGuide::steps($business) : [];
        $sms_ready = app(SmsUtil::class)->isReady();
        $wa = $row ? FeeUtil::whatsappLink($row->mobile, $this->feeUtil->reminderText($row)) : null;

        return view('superadmin::business.show')->with(compact(
            'business', 'row', 'created_by', 'subscriptions', 'current', 'payments', 'usage', 'wa', 'installments', 'notes', 'tickets', 'guide', 'sms_ready'
        ));
    }

    /**
     * Edit the shop and its owner.
     */
    public function edit($id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business = Business::with(['locations', 'owner'])->findOrFail($id);
        $districts = config('superadmin.districts');
        $languages = $this->languages();

        return view('superadmin::business.edit')->with(compact('business', 'districts', 'languages') + ['features' => array_keys(self::FEATURES), 'features_on' => $this->featuresOn($business)]);
    }

    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business = Business::with(['locations', 'owner'])->findOrFail($id);
        $data = $request->validate($this->shopRules($business->owner_id), $this->shopMessages());

        DB::transaction(function () use ($business, $data) {
            $business->update(['name' => $data['name'], 'tax_label_1' => $business->tax_label_1 ?: 'BIN', 'tax_number_1' => $data['bin'] ?? null]);
            $this->saveFeatures($business, $data['features'] ?? []);
            $owner = $business->owner;
            // the name is one field here; only touch the parts when it really changed
            if (trim($owner->first_name.' '.$owner->last_name) !== $data['owner_name']) {
                $owner->first_name = $data['owner_name'];
                $owner->last_name = null;
            }
            $owner->username = $data['username'];
            $owner->email = $data['email'] ?? null;
            $owner->contact_number = $data['mobile'];
            $owner->language = $data['language'];
            $owner->save();
            if ($location = $business->locations->first()) {
                $location->update([
                    'mobile' => $data['mobile'],
                    'landmark' => $data['address'] ?? '',
                    'city' => $data['city'] ?? '',
                    'state' => $data['state'] ?? '',
                    'zip_code' => $data['zip_code'] ?? '',
                ]);
            }
        });

        SaasActivity::add('shop_edited', $business);

        return redirect('superadmin/business/'.$id)->with('status', ['success' => 1, 'msg' => __('superadmin::saas.subscriber_updated')]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $notAllowed = $this->businessUtil->notAllowedInDemo();
            if (! empty($notAllowed)) {
                return $notAllowed;
            }

            //The platform owner's own business can never be deleted from here.
            if (in_array($id, $this->feeUtil->platformOwnerBusinessIds()) || request()->session()->get('user.business_id') == $id) {
                $output = ['success' => 0, 'msg' => __('superadmin::lang.cannot_delete_current_business')];

                return back()->with('status', $output);
            }

            // everything the shop has goes with it, so the name must be typed to confirm
            $name = Business::where('id', $id)->value('name');
            if ($name === null || trim((string) request()->input('confirm_name')) !== trim($name)) {
                return back()->with('status', ['success' => 0, 'msg' => __('superadmin::saas.delete_name_mismatch')]);
            }

            DB::beginTransaction();

            //Delete related products & transactions.
            $products_id = Product::where('business_id', $id)->pluck('id')->toArray();
            if (! empty($products_id)) {
                VariationLocationDetails::whereIn('product_id', $products_id)->delete();
            }
            Transaction::where('business_id', $id)->delete();

            // not tied to the business by a foreign key, so they would stay behind
            DB::table('notifications')->where('notifiable_type', User::class)
                ->whereIn('notifiable_id', User::withTrashed()->where('business_id', $id)->pluck('id'))->delete();
            Permission::whereIn('name', DB::table('business_locations')->where('business_id', $id)->pluck('id')->map(function ($l) {
                return 'location.'.$l;
            }))->get()->each->delete();

            $paid = (float) SubscriptionPayment::where('business_id', $id)->sum('amount');
            $images = \Modules\Superadmin\Entities\SaasTicketMessage::whereIn('ticket_id', SaasTicket::where('business_id', $id)->pluck('id'))->whereNotNull('image')->pluck('image');
            Business::where('id', $id)
                ->delete();

            DB::commit();
            \Storage::disk('private')->delete($images->all());
            SaasActivity::add('shop_deleted', (object) ['id' => $id, 'name' => $name], ['amount' => $paid]);

            $output = ['success' => 1, 'msg' => __('lang_v1.success')];

            return redirect()
                ->action([\Modules\Superadmin\Http\Controllers\BusinessController::class, 'index'])
                ->with('status', $output);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];

            return back()->with('status', $output)->withInput();
        }
    }

    /**
     * Changes the activation status of a business.
     *
     * @return Response
     */
    public function toggleActive(Request $request, $business_id, $is_active)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $notAllowed = $this->businessUtil->notAllowedInDemo();
        if (! empty($notAllowed)) {
            return $notAllowed;
        }

        if (in_array($business_id, $this->feeUtil->platformOwnerBusinessIds())) {
            return back()->with('status', ['success' => 0, 'msg' => __('superadmin::saas.cannot_stop_own')]);
        }

        Business::where('id', $business_id)
            ->update(['is_active' => $is_active ? 1 : 0]);

        SaasActivity::add($is_active ? 'login_opened' : 'login_stopped', $business_id);
        $output = ['success' => 1,
            'msg' => $is_active ? __('superadmin::saas.login_opened') : __('superadmin::saas.login_stopped'),
        ];

        return back()->with('status', $output);
    }

    /**
     * Shows user list for a particular business
     *
     * @return Response
     */
    public function usersList($business_id)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $user_id = request()->session()->get('user.id');

            $users = User::where('business_id', $business_id)
                        ->where('id', '!=', $user_id)
                        ->where('is_cmmsn_agnt', 0)
                        ->select(['id', 'username',
                            DB::raw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) as full_name"), 'email', ]);

            return Datatables::of($users)
                ->addColumn(
                    'role',
                    function ($row) {
                        $role_name = $this->moduleUtil->getUserRoleName($row->id);

                        return $role_name;
                    }
                )
                ->addColumn(
                    'action',
                    '@can("saas.login_as")
                        <a href="#" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-primary update_user_password" data-user_id="{{$id}}" data-user_name="{{$full_name}}"><i class="glyphicon glyphicon-edit"></i> @lang("superadmin::lang.update_password")</a>
                        &nbsp;
                        @if(!empty($username))
                        <a href="{{route("sign-in-as-user", $id)}}?save_current=true" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-accent"><i class="fas fa-sign-in-alt"></i> @lang("lang_v1.login_as_username", ["username" => $username])</a>
                        @endif
                    @endcan'
                )
                ->filterColumn('full_name', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) like ?", ["%{$keyword}%"]);
                })
                ->removeColumn('id')
                ->rawColumns(['action'])
                ->make(true);
        }
    }

    /**
     * Updates user password from superadmin
     *
     * @return Response
     */
    public function updatePassword(Request $request)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $notAllowed = $this->businessUtil->notAllowedInDemo();
            if (! empty($notAllowed)) {
                return $notAllowed;
            }

            if (mb_strlen((string) $request->input('password')) < 6) {
                return ['success' => 0, 'msg' => __('superadmin::saas.err_password')];
            }
            $user = User::findOrFail($request->input('user_id'));
            $user->password = Hash::make($request->input('password'));
            $user->save();
            SaasActivity::add('password_changed', $user->business_id, ['username' => $user->username]);

            //Send password update notification. The password is already changed, so a mail problem must not look like a failure.
            if (! empty($user->email) && $this->moduleUtil->IsMailConfigured()) {
                try {
                    $user->notify(new PasswordUpdateNotification($request->input('password')));
                } catch (\Throwable $e) {
                    \Log::warning('Password email not sent: '.$e->getMessage());
                }
            }

            $output = ['success' => 1,
                'msg' => __('superadmin::lang.password_updated_successfully'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => 0,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }
}
