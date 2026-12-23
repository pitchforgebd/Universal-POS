<?php

namespace Modules\Superadmin\Utils;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Fees received between two dates, split by month, package, district and method,
 * with the shops that came and the shops that left.
 */
class IncomeReport
{
    protected $feeUtil;

    public function __construct(FeeUtil $feeUtil)
    {
        $this->feeUtil = $feeUtil;
    }

    protected function payments($from, $to)
    {
        $district = DB::table('business_locations')->whereNull('deleted_at')
            ->select('business_id', DB::raw("SUBSTRING_INDEX(GROUP_CONCAT(NULLIF(TRIM(state), '') ORDER BY id SEPARATOR '|'), '|', 1) as district"))
            ->groupBy('business_id');

        return DB::table('subscription_payments as sp')
            ->join('subscriptions as s', 's.id', '=', 'sp.subscription_id')
            ->leftJoin('packages as p', 'p.id', '=', 's.package_id')
            ->leftJoin('business as b', 'b.id', '=', 'sp.business_id')
            ->leftJoinSub($district, 'd', 'd.business_id', '=', 'sp.business_id')
            ->whereBetween('sp.paid_on', [$from, $to]);
    }

    protected function grouped($from, $to, $column)
    {
        return $this->payments($from, $to)
            ->select(DB::raw("$column as label"), DB::raw('SUM(sp.amount) as total'), DB::raw('COUNT(DISTINCT sp.business_id) as shops'))
            ->groupBy('label')->orderByDesc('total')->get();
    }

    public function build($from, $to)
    {
        $first = Carbon::parse($from)->startOfMonth();
        $last = Carbon::parse($to)->startOfMonth();
        $own = $this->feeUtil->platformOwnerBusinessIds();

        $received = $this->payments($from, $to)->selectRaw("DATE_FORMAT(sp.paid_on, '%Y-%m') as ym, SUM(sp.amount) as total")->groupBy('ym')->pluck('total', 'ym');
        $new = DB::table('business')->whereNotIn('id', $own)->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as n")->groupBy('ym')->pluck('n', 'ym');

        // left: the last plan ended in this period, nothing followed, and the extra days are over too
        $grace = \Modules\Superadmin\Entities\Subscription::grace_days();
        $lost = $this->feeUtil->subscribers()->whereNotNull('end_date')->where(function ($q) use ($grace) {
                $q->where('days_left', '<', -$grace)->orWhere(fn ($t) => $t->where('ends_in_trial', 1)->where('days_left', '<', 0));
            })
            ->whereBetween('end_date', [$from, $to])->orderByDesc('end_date')->get();
        $lost_by_month = $lost->countBy(fn ($r) => substr($r->end_date, 0, 7));

        $months = [];
        for ($m = $first->copy(); $m->lte($last); $m->addMonth()) {
            $k = $m->format('Y-m');
            $months[] = [
                'label' => $m->copy()->locale(app()->getLocale())->translatedFormat('M Y'),
                'short' => $m->copy()->locale(app()->getLocale())->translatedFormat('M y'),
                'received' => (float) ($received[$k] ?? 0),
                'new' => (int) ($new[$k] ?? 0),
                'lost' => (int) ($lost_by_month[$k] ?? 0),
            ];
        }

        $none = __('superadmin::saas.not_given');

        return [
            'months' => $months,
            'packages' => $this->grouped($from, $to, 'p.name')->each(fn ($r) => $r->label = $r->label ?: $none),
            'districts' => $this->grouped($from, $to, 'd.district')->each(fn ($r) => $r->label = $r->label ?: $none),
            'methods' => $this->grouped($from, $to, 'sp.method')->each(fn ($r) => $r->label = FeeUtil::methodLabel($r->label) ?: $none),
            'lost' => $lost,
            'total' => (float) array_sum(array_column($months, 'received')),
            'new' => array_sum(array_column($months, 'new')),
            'due' => $this->feeUtil->summary()['due'],
        ];
    }

    /** Every payment of the period, for the Excel file. */
    public function paymentRows($from, $to)
    {
        return $this->payments($from, $to)->leftJoin('users as u', 'u.id', '=', 'sp.created_by')
            ->orderBy('sp.paid_on')->orderBy('sp.id')
            ->get(['sp.paid_on', 'b.name as shop', 'd.district', 'p.name as package', 'sp.amount', 'sp.method', 'sp.reference', 'u.first_name as receiver']);
    }
}
