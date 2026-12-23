<?php

namespace Modules\Superadmin\Http\Controllers;

use App\Business;
use Illuminate\Routing\Controller;

/** Buttons of the setup guide on the shop's home page. */
class SetupGuideController extends Controller
{
    protected function shop()
    {
        $user = auth()->user();
        abort_unless($user->hasRole('Admin#'.$user->business_id), 403);

        return Business::with('locations')->findOrFail($user->business_id);
    }

    public function hide()
    {
        $this->shop()->forceFill(['setup_hidden_at' => now()])->save();

        return redirect('home');
    }

    /** A made-up receipt, to see whether the printer and paper width are right. */
    public function testReceipt()
    {
        $shop = $this->shop();
        if (empty($shop->test_receipt_at)) {
            $shop->forceFill(['test_receipt_at' => now()])->save();
        }

        return view('superadmin::support.test_receipt')->with(['shop' => $shop, 'location' => $shop->locations->first()]);
    }
}
