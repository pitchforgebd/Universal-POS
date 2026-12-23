<?php

namespace Modules\Superadmin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Superadmin\Entities\SaasActivity;

/** Who did what in the console. For the owner only. */
class ActivityController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('saas.owner'), 403);
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'business_id' => 'nullable|integer', 'user_id' => 'nullable|integer']);

        $rows = SaasActivity::query()
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->business_id, fn ($q, $v) => $q->where('business_id', $v))
            ->when(in_array($request->action, SaasActivity::ACTIONS, true), fn ($q) => $q->where('action', $request->action))
            ->when($request->from, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($request->to, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->orderByDesc('id')->paginate(50)->withQueryString();
        $people = SaasActivity::whereNotNull('user_id')->selectRaw('user_id, MAX(user_name) as name')->groupBy('user_id')->pluck('name', 'user_id');
        $actions = collect(SaasActivity::ACTIONS)->mapWithKeys(fn ($a) => [$a => __('superadmin::saas.actn_'.$a)]);
        $shops = SaasActivity::whereNotNull('business_id')->selectRaw('business_id, MAX(business_name) as name')->groupBy('business_id')->orderBy('name')->pluck('name', 'business_id');

        return view('superadmin::activity.index')->with(compact('rows', 'people', 'actions', 'shops'));
    }
}
