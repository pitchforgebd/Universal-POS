<?php

namespace Modules\Superadmin\Http\Controllers;

use App\Business;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Superadmin\Entities\SuperadminCommunicatorLog;
use Modules\Superadmin\Notifications\SuperadminCommunicator;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Routing\Controller;

class CommunicatorController extends Controller
{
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

        $businesses = Business::orderby('name')
                                ->pluck('name', 'id');

        return view('superadmin::communicator.index')
                ->with(compact('businesses'));
    }

    /**
     * Sends notification to the required business owners.
     *
     * @param  Request  $request
     * @return Response
     */
    public function send(Request $request)
    {
        if (! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        //Disable in demo
        if (config('app.env') == 'demo') {
            $output = ['success' => 0,
                'msg' => 'Feature disabled in demo!!',
            ];

            return back()->with('status', $output);
        }

        $request->validate([
            'recipients' => 'required|array',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);
        $input = $request->only(['recipients', 'subject', 'message']);

        //Get business owners
        $business_owners = User::join('business as B', 'users.id', '=', 'B.owner_id')
                        ->whereIn('B.id', $input['recipients'])
                        ->select('users.*')
                        ->groupBy('users.id')
                        ->get();

        // The in-app message goes first, so a mail problem never stops it from reaching a shop
        \Notification::sendNow($business_owners, new SuperadminCommunicator($input), ['database']);
        $mail_note = $this->emailOwners($business_owners, $input);

        //Create Log
        SuperadminCommunicatorLog::create([
            'business_ids' => $input['recipients'],
            'subject' => $input['subject'],
            'message' => $input['message'],
        ]);

        \Modules\Superadmin\Entities\SaasActivity::add('message_sent', null, ['subject' => $input['subject']]);
        $output = ['success' => 1,
            'msg' => trim(__('superadmin::saas.msg_sent_in_app', ['count' => $business_owners->count()]).' '.$mail_note),
        ];

        return back()->with('status', $output);
    }

    /**
     * Emails the message to each owner and says how it went.
     *
     * @return string
     */
    protected function emailOwners($owners, array $input)
    {
        if (! app(\App\Utils\ModuleUtil::class)->IsMailConfigured()) {
            return __('superadmin::saas.msg_mail_not_set');
        }

        $with_email = $owners->filter(fn ($owner) => ! empty($owner->email));
        $sent = 0;
        $failed_in_a_row = 0;
        foreach ($with_email as $owner) {
            try {
                $owner->notifyNow(new SuperadminCommunicator($input), ['mail']);
                $sent++;
                $failed_in_a_row = 0;
            } catch (\Throwable $e) {
                \Log::warning('Message email not sent to user '.$owner->id.': '.$e->getMessage());
                // the mail server itself is down: do not keep the page waiting for every shop
                if (++$failed_in_a_row >= 3) {
                    break;
                }
            }
        }

        $not_sent = $owners->count() - $sent;

        return $not_sent > 0
            ? __('superadmin::saas.msg_mail_partly', ['sent' => $sent, 'failed' => $not_sent])
            : __('superadmin::saas.msg_mail_sent', ['sent' => $sent]);
    }

    public function getHistory()
    {
        $history = SuperadminCommunicatorLog::select('subject', 'message', 'created_at');

        return Datatables::of($history)
                         ->editColumn(
                             'created_at',
                             '{{@format_date($created_at)}} {{@format_time($created_at)}}'
                         )
                         ->rawColumns([1])
                         ->make(false);
    }
}
