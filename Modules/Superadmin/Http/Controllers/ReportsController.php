<?php

namespace Modules\Superadmin\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Superadmin\Exports\IncomeExport;
use Modules\Superadmin\Utils\IncomeReport;

class ReportsController extends Controller
{
    protected function period(Request $request)
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        $from = $request->filled('from') ? Carbon::parse($request->from) : today()->startOfYear();
        $to = $request->filled('to') ? Carbon::parse($request->to) : today();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        // five years at most, to keep the page readable
        if ($from->diffInMonths($to) > 60) {
            $from = $to->copy()->subMonths(60);
        }

        return [$from->toDateString(), $to->toDateString()];
    }

    public function income(Request $request, IncomeReport $report)
    {
        [$from, $to] = $this->period($request);

        return view('superadmin::reports.income')->with(['r' => $report->build($from, $to), 'from' => $from, 'to' => $to]);
    }

    public function export(Request $request, IncomeReport $report)
    {
        [$from, $to] = $this->period($request);

        return Excel::download(new IncomeExport($report->build($from, $to), $report->paymentRows($from, $to)), "income-$from-to-$to.xlsx");
    }
}
