<?php

namespace Modules\Superadmin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\SaasTicket;
use Modules\Superadmin\Notifications\TicketAnswered;

/** Problems reported by shops, seen from the platform's side. */
class TicketsController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['answered', 'closed'], true) ? $request->status : 'open';
        $counts = SaasTicket::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $tickets = SaasTicket::with(['business', 'user'])->withCount('messages')->where('status', $status)
            ->orderBy('last_message_at', $status == 'open' ? 'asc' : 'desc')->paginate(30)->withQueryString();

        return view('superadmin::tickets.index')->with(compact('tickets', 'counts', 'status'));
    }

    public function show($id)
    {
        $ticket = SaasTicket::with(['business', 'user', 'messages.user'])->findOrFail($id);

        return view('superadmin::tickets.show')->with(['ticket' => $ticket, 'team' => true]);
    }

    public function reply(Request $request, $id)
    {
        $ticket = SaasTicket::with('user')->findOrFail($id);
        $data = $request->validate(['body' => 'required|string|max:5000', 'image' => SupportController::IMAGE_RULE]);
        $file = $request->hasFile('image') ? $request->file('image')->store('support', 'private') : null;
        DB::transaction(function () use ($ticket, $data, $file) {
            $ticket->messages()->create(['user_id' => auth()->id(), 'from_team' => 1, 'body' => $data['body'], 'image' => $file]);
            $ticket->update(['status' => 'answered', 'last_message_at' => now()]);
        });
        optional($ticket->user)->notifyNow(new TicketAnswered($ticket));
        SaasActivity::add('ticket_answered', $ticket->business_id, ['subject' => $ticket->subject]);

        return back()->with('status', ['success' => 1, 'msg' => __('superadmin::saas.reply_sent')]);
    }

    public function close($id)
    {
        $ticket = SaasTicket::findOrFail($id);
        $open = $ticket->status == 'closed';
        $ticket->update(['status' => $open ? 'open' : 'closed']);
        if (! $open) {
            SaasActivity::add('ticket_closed', $ticket->business_id, ['subject' => $ticket->subject]);
        }

        return back()->with('status', ['success' => 1, 'msg' => $open ? __('superadmin::saas.ticket_reopened') : __('superadmin::saas.ticket_closed_msg')]);
    }
}
