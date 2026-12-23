<?php

namespace App\Http\Controllers;

use App\Business;
use App\BusinessLocation;
use App\Utils\Util;
use App\Utils\VatRegisterUtil;
use App\VatReturn;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Bangladesh VAT: Mushak-6.1, 6.2 and 6.2.1 registers and the Mushak-9.1 worksheet.
 */
class VatController extends Controller
{
    // rows drawn on the page; the Excel (CSV) file always has all of them
    protected const MAX_ROWS = 2000;

    protected $vat;

    protected $util;

    public function __construct(VatRegisterUtil $vat, Util $util)
    {
        $this->vat = $vat;
        $this->util = $util;
    }

    protected function authorizeVat()
    {
        if (! auth()->user()->can('tax_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        return request()->session()->get('user.business_id');
    }

    /** The return covers the whole business, so it needs access to every location. */
    protected function authorizeReturn()
    {
        $business_id = $this->authorizeVat();
        if (auth()->user()->permitted_locations() !== 'all') {
            abort(403, __('vat.all_locations_needed'));
        }

        return $business_id;
    }

    protected function month($value)
    {
        if (is_string($value) && preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('!Y-m', $value);
        }

        return now()->startOfMonth();
    }

    /** Location ids to report on, never more than the user may see. */
    protected function locations(Request $request, $business_id)
    {
        $permitted = auth()->user()->permitted_locations();
        $chosen = (int) $request->input('location_id');
        if (! $chosen) {
            return $permitted;
        }
        $exists = BusinessLocation::where('business_id', $business_id)->where('id', $chosen)->exists();
        if (! $exists || ($permitted !== 'all' && ! in_array($chosen, $permitted))) {
            abort(403, 'Unauthorized action.');
        }

        return [$chosen];
    }

    public function index(Request $request)
    {
        $business_id = $this->authorizeVat();
        $month = $this->month($request->input('month'));
        $business = Business::findOrFail($business_id);
        $can_return = auth()->user()->permitted_locations() === 'all';
        $returns = $can_return ? VatReturn::where('business_id', $business_id)->orderByDesc('period')->limit(24)->get() : collect();

        return view('vat.index', compact('month', 'business', 'returns', 'can_return'));
    }

    public function register(Request $request, $form)
    {
        $business_id = $this->authorizeVat();
        $month = $this->month($request->input('month'));
        $business = Business::findOrFail($business_id);
        $locations = $this->locations($request, $business_id);
        $location_id = (int) $request->input('location_id') ?: null;
        $table = $this->vat->setScope($business_id, $month, $locations)->table($form);

        if ($request->input('download')) {
            return $this->csv($table, $month);
        }

        $total_rows = count($table['rows']);
        $table['rows'] = array_slice($table['rows'], 0, self::MAX_ROWS);
        $business_locations = BusinessLocation::forDropdown($business_id, true);
        $location = $location_id ? BusinessLocation::find($location_id) : BusinessLocation::where('business_id', $business_id)->orderBy('id')->first();

        return view('vat.register', compact('table', 'form', 'month', 'business', 'business_locations', 'location', 'location_id', 'total_rows'));
    }

    protected function csv($table, Carbon $month)
    {
        $name = 'Mushak-'.$table['form'].'-'.$month->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($table) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the Bangla text correctly
            fputcsv($out, array_map(fn ($c) => ($c[0] ? $c[0].' - ' : '').$c[1], $table['columns']));
            foreach ($table['rows'] as $i => $row) {
                fputcsv($out, array_merge([$i + 1], array_map([$this, 'csvCell'], $row)));
            }
            $totals = array_fill(0, count($table['columns']), '');
            $totals[1] = 'সর্বমোট';
            foreach ($table['totals'] as $c => $v) {
                $totals[$c] = round($v, 2);
            }
            fputcsv($out, $totals);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function csvCell($cell)
    {
        if (is_array($cell)) {
            if (isset($cell['d'])) {
                return Carbon::parse($cell['d'])->format('d/m/Y');
            }

            return isset($cell['m']) ? round($cell['m'], 2) : round($cell['q'] ?? 0, 4);
        }

        // names typed by people must not run as Excel formulas
        return preg_match('/^[=+\-@\t\r]/', (string) $cell) ? "'".$cell : (string) $cell;
    }

    /** Typed-in amounts for a month that was never saved: carried over from the last return. */
    protected function defaults($business_id, Carbon $month)
    {
        $last = VatReturn::where('business_id', $business_id)->where('period', '<', $month->format('Y-m-d'))->orderByDesc('period')->first();
        $entries = ['trade' => $last->entries['trade'] ?? 0, 'credit' => $last->entries['credit'] ?? 1];
        // only a filed return of the month just before has a final closing balance
        if ($last && $last->filed_at && $last->period->format('Y-m') === $month->copy()->subMonth()->format('Y-m')) {
            $entries['52'] = max(0, $last->figures['notes']['65'] ?? 0);
            $entries['53'] = max(0, $last->figures['notes']['66'] ?? 0);
        }

        return $entries;
    }

    protected function figures($business_id, Carbon $month, array $entries)
    {
        $auto = $this->vat->setScope($business_id, $month)->returnFigures(! empty($entries['trade']), ! empty($entries['credit']));

        return ['auto' => $auto['notes'], 'warnings' => $auto['warnings'], 'notes' => $this->vat->calculate($auto['notes'], $entries)];
    }

    public function show(Request $request)
    {
        $business_id = $this->authorizeReturn();
        $month = $this->month($request->input('month'));
        $business = Business::findOrFail($business_id);
        $location = BusinessLocation::where('business_id', $business_id)->orderBy('id')->first();

        $return = VatReturn::where('business_id', $business_id)->where('period', $month->format('Y-m-d'))->first();
        $entries = $return ? $return->entries : $this->defaults($business_id, $month);
        $filed = $return && $return->filed_at;
        $data = $filed ? $return->figures : $this->figures($business_id, $month, $entries);
        $month_open = $month->copy()->endOfMonth()->isFuture();

        return view('vat.return', compact('month', 'business', 'location', 'return', 'entries', 'filed', 'data', 'month_open'));
    }

    public function save(Request $request)
    {
        $business_id = $this->authorizeReturn();
        $request->validate(['month' => ['required', 'regex:/^20\d\d-(0[1-9]|1[0-2])$/'], 'reference' => 'nullable|string|max:100']);
        $month = $this->month($request->input('month'));
        $back = redirect()->action([self::class, 'show'], ['month' => $month->format('Y-m')]);

        $return = VatReturn::firstOrNew(['business_id' => $business_id, 'period' => $month->format('Y-m-d')]);
        if ($return->filed_at) {
            return $back->with('status', ['success' => 0, 'msg' => __('vat.already_filed')]);
        }

        $entries = ['trade' => $request->input('trade') ? 1 : 0, 'credit' => $request->input('credit') ? 1 : 0];
        foreach (VatRegisterUtil::ENTRY_KEYS as $k) {
            $value = $request->input('n.'.$k);
            $amount = is_scalar($value) ? round((float) $this->util->num_uf($value), 2) : 0;
            $entries[$k] = max(0, min($amount, 999999999999));
        }
        foreach (['27_text', '32_text'] as $k) {
            $text = $request->input($k);
            $entries[$k] = is_string($text) ? mb_substr(trim($text), 0, 255) : '';
        }

        $file = $request->input('action') === 'file';
        if ($file && $month->copy()->endOfMonth()->isFuture()) {
            return $back->with('status', ['success' => 0, 'msg' => __('vat.month_not_over')]);
        }

        $return->entries = $entries;
        $return->reference = $request->input('reference');
        $return->updated_by = auth()->id();
        if ($file) {
            $return->figures = $this->figures($business_id, $month, $entries);
            $return->filed_at = now();
        }
        $return->save();

        return $back->with('status', ['success' => 1, 'msg' => __($file ? 'vat.filed_success' : 'vat.saved')]);
    }

    /** Opens a filed return again, e.g. to prepare an amended one. */
    public function reopen(Request $request)
    {
        $business_id = $this->authorizeReturn();
        $month = $this->month($request->input('month'));
        VatReturn::where('business_id', $business_id)->where('period', $month->format('Y-m-d'))->whereNotNull('filed_at')
            ->update(['filed_at' => null, 'figures' => null, 'updated_by' => auth()->id()]);

        return redirect()->action([self::class, 'show'], ['month' => $month->format('Y-m')])->with('status', ['success' => 1, 'msg' => __('vat.reopened')]);
    }
}
