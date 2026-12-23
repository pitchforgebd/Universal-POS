<?php

namespace Modules\Superadmin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Superadmin\Entities\SaasTicket;
use Modules\Superadmin\Entities\SaasTicketMessage;

/**
 * Help page inside the shop's panel. Open to every user of the shop, with or without a running plan.
 * Staff see the problems they reported, the shop's admin sees all of the shop's.
 */
class SupportController extends Controller
{
    const IMAGE_RULE = 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096';

    protected function mine()
    {
        $user = auth()->user();
        $q = SaasTicket::where('business_id', $user->business_id);

        return $user->hasRole('Admin#'.$user->business_id) ? $q : $q->where('user_id', $user->id);
    }

    public function index()
    {
        $tickets = $this->mine()->with('user')->orderByDesc('last_message_at')->paginate(20);
        $support_phone = \App\System::getProperty('support_phone');

        return view('superadmin::support.index')->with(compact('tickets', 'support_phone'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['subject' => 'required|string|max:150', 'body' => 'required|string|max:5000', 'image' => self::IMAGE_RULE]);
        $file = $request->hasFile('image') ? $request->file('image')->store('support', 'private') : null;
        $ticket = DB::transaction(function () use ($data, $file) {
            $ticket = SaasTicket::create(['business_id' => auth()->user()->business_id, 'user_id' => auth()->id(), 'subject' => $data['subject'], 'status' => 'open', 'last_message_at' => now()]);
            $ticket->messages()->create(['user_id' => auth()->id(), 'body' => $data['body'], 'image' => $file]);

            return $ticket;
        });

        return redirect('support/'.$ticket->id)->with('status', ['success' => 1, 'msg' => __('superadmin::saas.ticket_sent')]);
    }

    public function show($id)
    {
        $ticket = $this->mine()->with(['messages.user', 'user'])->findOrFail($id);

        return view('superadmin::tickets.show')->with(['ticket' => $ticket, 'team' => false]);
    }

    /** A new message opens the ticket again. */
    public function reply(Request $request, $id)
    {
        $ticket = $this->mine()->findOrFail($id);
        $data = $request->validate(['body' => 'required|string|max:5000', 'image' => self::IMAGE_RULE]);
        $file = $request->hasFile('image') ? $request->file('image')->store('support', 'private') : null;
        DB::transaction(function () use ($ticket, $data, $file) {
            $ticket->messages()->create(['user_id' => auth()->id(), 'body' => $data['body'], 'image' => $file]);
            $ticket->update(['status' => 'open', 'last_message_at' => now()]);
        });

        return back()->with('status', ['success' => 1, 'msg' => __('superadmin::saas.ticket_sent')]);
    }

    /** Screenshots can show customers and money, so they are not kept in the public folder. */
    public function image($message_id)
    {
        $message = SaasTicketMessage::whereNotNull('image')->findOrFail($message_id);
        $allowed = auth()->user()->can('superadmin') ? auth()->user()->can('saas.support') : $this->mine()->where('id', $message->ticket_id)->exists();
        abort_unless($allowed && Storage::disk('private')->exists($message->image), 404);

        return Storage::disk('private')->response($message->image, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=3600']);
    }
}
