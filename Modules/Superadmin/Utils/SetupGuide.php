<?php

namespace Modules\Superadmin\Utils;

use App\Business;
use Illuminate\Support\Facades\DB;

/**
 * First steps of a new shop, ticked off from what the shop has really done.
 */
class SetupGuide
{
    /** The guide is for new shops; older ones have found their way. */
    const DAYS = 60;

    /** @return array steps with key, url and done */
    public static function steps($business)
    {
        $id = $business->id;
        $has = fn ($table, $where = []) => DB::table($table)->where('business_id', $id)->where($where)->exists();

        return [
            ['key' => 'details', 'url' => url('business/settings'), 'done' => ! empty($business->logo)],
            ['key' => 'products', 'url' => url('products/create'), 'done' => $has('products', [['type', '!=', 'modifier']])],
            ['key' => 'vat', 'url' => url('tax-rates'), 'done' => $has('tax_rates')],
            ['key' => 'stock', 'url' => url('purchases/create'), 'done' => DB::table('transactions')->where('business_id', $id)->whereIn('type', ['purchase', 'opening_stock'])->exists()],
            ['key' => 'receipt', 'url' => url('setup-guide/test-receipt'), 'done' => ! empty($business->test_receipt_at), 'blank' => true],
            ['key' => 'sale', 'url' => url('pos/create'), 'done' => $has('transactions', [['type', '=', 'sell'], ['status', '=', 'final']])],
        ];
    }

    /** Steps to show on the shop's home page, or null when there is nothing left to say. */
    public static function forHome($business_id)
    {
        $business = Business::find($business_id);
        if (empty($business) || $business->setup_hidden_at || $business->created_at->lt(now()->subDays(self::DAYS))) {
            return null;
        }
        $steps = self::steps($business);

        return in_array(false, array_column($steps, 'done'), true) ? $steps : null;
    }
}
