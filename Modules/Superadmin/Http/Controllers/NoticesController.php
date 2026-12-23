<?php

namespace Modules\Superadmin\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\SaasNotice;

/** One message shown on top of every page in every shop, between two dates. */
class NoticesController extends Controller
{
    public function index()
    {
        $notices = SaasNotice::with('author')->orderByDesc('id')->limit(100)->get();

        return view('superadmin::notices.index')->with(compact('notices'));
    }

    public function store(Request $request)
    {
        $data = $this->check($request);
        SaasNotice::create($data + ['created_by' => auth()->id()]);
        SaasActivity::add('notice_saved');

        return redirect('superadmin/notices')->with('status', ['success' => 1, 'msg' => __('superadmin::saas.notice_saved')]);
    }

    public function edit($id)
    {
        return view('superadmin::notices.edit_modal')->with(['notice' => SaasNotice::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        SaasNotice::findOrFail($id)->update($this->check($request));
        SaasActivity::add('notice_saved');

        return redirect('superadmin/notices')->with('status', ['success' => 1, 'msg' => __('superadmin::saas.notice_saved')]);
    }

    public function destroy($id)
    {
        SaasNotice::findOrFail($id)->delete();
        SaasActivity::add('notice_deleted');

        return redirect('superadmin/notices')->with('status', ['success' => 1, 'msg' => __('superadmin::saas.notice_removed')]);
    }

    protected function check(Request $request)
    {
        $data = $request->validate([
            'message' => 'required|string|max:500',
            'tone' => 'required|in:info,warning',
            'from' => 'required|date',
            'until' => 'required|date|after_or_equal:from',
        ]);

        return [
            'message' => $data['message'],
            'tone' => $data['tone'],
            'starts_at' => Carbon::parse($data['from'])->startOfDay(),
            'ends_at' => Carbon::parse($data['until'])->endOfDay()->startOfSecond(),
        ];
    }
}
