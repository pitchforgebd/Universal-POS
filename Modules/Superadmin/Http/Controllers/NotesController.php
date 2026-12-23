<?php

namespace Modules\Superadmin\Http\Controllers;

use App\Business;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Superadmin\Entities\SaasNote;
use Modules\Superadmin\Utils\FeeUtil;

/** Notes about a shop, some with a day on which somebody should call back. */
class NotesController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'business_id' => 'required|exists:business,id',
            'note' => 'required|string|max:2000',
            'follow_up_on' => 'nullable|date',
        ]);
        SaasNote::create($data + ['created_by' => auth()->id()]);

        return back()->with('status', ['success' => 1, 'msg' => __('superadmin::saas.note_saved')]);
    }

    /** Ticks a follow-up off, or puts it back. */
    public function done($id)
    {
        $note = SaasNote::findOrFail($id);
        $note->update(['done_at' => $note->done_at ? null : now()]);

        return back()->with('status', ['success' => 1, 'msg' => $note->done_at ? __('superadmin::saas.follow_up_done') : __('superadmin::saas.follow_up_back')]);
    }

    /** Own notes only; the owner can remove any. */
    public function destroy($id)
    {
        $note = SaasNote::findOrFail($id);
        abort_unless($note->created_by == auth()->id() || auth()->user()->can('saas.owner'), 403);
        $note->delete();

        return back()->with('status', ['success' => 1, 'msg' => __('superadmin::saas.note_removed')]);
    }
}
