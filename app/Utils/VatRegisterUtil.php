<?php

namespace App\Utils;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Bangladesh VAT registers (Mushak-6.1, 6.2, 6.2.1) and the Mushak-9.1 return worksheet.
 *
 * Both are built from the same priced lines, so register totals always equal the return.
 * - Line values follow the issued Mushak-6.3: price before tax x quantity. An invoice-level
 *   discount is not taken off the line (6.3 shows it below the lines) unless the tax itself was
 *   charged on the whole invoice, in which case the tax was worked out after the discount.
 * - A return belongs to the month the return was made, not the month of the original sale.
 * - Stock is valued at moving average purchase cost before tax.
 */
class VatRegisterUtil
{
    public const STANDARD_RATE = 15.0;

    // typed-in notes that are moved out of an automatic note instead of being added on top
    public const MOVED_FROM = ['2a' => '3a', '10a' => '12a', '19a' => '20a'];

    // every amount that can be typed in on the Mushak-9.1 worksheet
    public const ENTRY_KEYS = [
        '2a', '5a', '5b', '5c', '6a', '6b', '6c', '10a', '11a', '13a', '15a', '15b', '15s', '17a', '17b', '18a', '18b',
        '19a', '22a', '24', '25', '27', '29', '30', '32', '40', '41', '42', '43', '44', '45', '46', '47', '48', '49',
        '52', '53', '54', '55', '58', '59', '60', '61', '62', '63', '64', '67', '68',
    ];

    protected $taxes = [];

    protected $business_id;

    protected $locations = 'all';

    protected $start;

    protected $end;

    /**
     * @param  array|string  $locations  'all' or a list of location ids
     */
    public function setScope($business_id, Carbon $month, $locations = 'all')
    {
        $this->business_id = $business_id;
        $this->start = $month->copy()->startOfMonth();
        $this->end = $month->copy()->startOfMonth()->addMonth(); // not included
        $this->locations = $locations;
        $this->taxes = $this->loadTaxes($business_id);

        return $this;
    }

    /**
     * Rates split into supplementary duty and VAT, the same way the Mushak-6.3 layout does it.
     */
    protected function loadTaxes($business_id)
    {
        $isSd = function ($name) {
            return preg_match('/\bSD\b|সম্পূরক/iu', (string) $name) === 1;
        };
        // deleted rates too: old invoices still use them
        $rows = DB::table('tax_rates')->where('business_id', $business_id)->get()->keyBy('id');
        $subs = DB::table('group_sub_taxes')->whereIn('group_tax_id', $rows->keys())->get()->groupBy('group_tax_id');

        $out = [];
        foreach ($rows as $id => $row) {
            $parts = $row->is_tax_group
                ? ($subs[$id] ?? collect())->map(fn ($s) => $rows[$s->tax_id] ?? null)->filter()
                : collect([$row]);
            $sd = (float) $parts->filter(fn ($p) => $isSd($p->name))->sum('amount');
            $vat = (float) $parts->reject(fn ($p) => $isSd($p->name))->sum('amount');
            $out[$id] = ['sd' => $sd, 'vat' => $vat, 'total' => $sd + $vat];
        }

        return $out;
    }

    /** @return array [sd, vat, vat rate] */
    protected function splitTax($tax_id, $amount)
    {
        $t = $this->taxes[$tax_id] ?? null;
        if (! $t || $t['total'] <= 0) {
            return [0.0, (float) $amount, $t ? $t['vat'] : null];
        }

        return [$amount * $t['sd'] / $t['total'], $amount * $t['vat'] / $t['total'], $t['vat']];
    }

    protected function transactions($types, $alias = 't')
    {
        $q = DB::table("transactions as $alias")
            ->where("$alias.business_id", $this->business_id)
            ->whereIn("$alias.type", (array) $types);
        if ($this->locations !== 'all') {
            $q->whereIn("$alias.location_id", $this->locations);
        }

        return $q;
    }

    protected function inPeriod($query)
    {
        return $query->where('t.transaction_date', '>=', $this->start)->where('t.transaction_date', '<', $this->end);
    }

    protected function docColumns()
    {
        return [
            't.id as tid', 't.transaction_date as date', 't.invoice_no', 't.ref_no', 't.is_export', 't.tax_id as order_tax_id',
            't.tax_amount as order_tax', 't.total_before_tax', 't.discount_type', 't.discount_amount', 't.final_total',
            'c.name as c_name', 'c.supplier_business_name as c_business', 'c.tax_number as bin', 'c.is_default as c_default',
            'c.address_line_1', 'c.address_line_2', 'c.city', 'c.state', 'c.mobile',
        ];
    }

    protected function withProduct($query, $line)
    {
        return $query->join('products as p', 'p.id', '=', "$line.product_id")
            ->leftJoin('variations as v', 'v.id', '=', "$line.variation_id")
            ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->leftJoin('contacts as c', 'c.id', '=', 't.contact_id');
    }

    protected function productColumns($line)
    {
        return ["$line.id as line_id", "$line.variation_id", "$line.tax_id", "$line.item_tax", 'p.name as product', 'p.type as p_type', 'v.name as variation', 'v.sub_sku', 'u.short_name as unit', 'p.enable_stock'];
    }

    /** Priced sale lines of the month. */
    public function sales()
    {
        $q = $this->withProduct($this->inPeriod($this->transactions('sell'))->where('t.status', 'final')
            ->join('transaction_sell_lines as l', 'l.transaction_id', '=', 't.id'), 'l');

        return $this->price($q->select(array_merge($this->docColumns(), $this->productColumns('l'), ['l.quantity as qty', 'l.unit_price_inc_tax', 'l.children_type']))
            ->orderBy('t.transaction_date')->orderBy('l.id')->get(), 'sell');
    }

    /** Priced lines of goods customers returned this month (credit notes). */
    public function saleReturns()
    {
        $q = $this->withProduct($this->inPeriod($this->transactions('sell_return'))
            ->join('transaction_sell_lines as l', 'l.transaction_id', '=', 't.return_parent_id')->where('l.quantity_returned', '>', 0), 'l');

        return $this->price($q->select(array_merge($this->docColumns(), $this->productColumns('l'), ['l.quantity_returned as qty', 'l.unit_price_inc_tax', 'l.children_type']))->get(), 'sell_return');
    }

    /** Priced purchase lines of the month, plus expenses that carry VAT. */
    public function purchases()
    {
        $q = $this->withProduct($this->inPeriod($this->transactions('purchase'))->where('t.status', 'received')
            ->join('purchase_lines as l', 'l.transaction_id', '=', 't.id'), 'l');
        $lines = $this->price($q->select(array_merge($this->docColumns(), $this->productColumns('l'), ['l.quantity as qty', 'l.purchase_price_inc_tax as unit_price_inc_tax']))
            ->orderBy('t.transaction_date')->orderBy('l.id')->get(), 'purchase');

        return array_merge($lines, $this->expenses('expense'));
    }

    /** Priced lines of goods sent back to suppliers this month, plus refunded VAT expenses (debit notes). */
    public function purchaseReturns()
    {
        $columns = array_merge($this->docColumns(), $this->productColumns('l'), ['l.quantity_returned as qty', 'l.purchase_price_inc_tax as unit_price_inc_tax']);
        // a return made from a purchase keeps its quantities on the purchase; a combined return has its own lines
        $linked = $this->withProduct($this->inPeriod($this->transactions('purchase_return'))->whereNotNull('t.return_parent_id')
            ->join('purchase_lines as l', 'l.transaction_id', '=', 't.return_parent_id')->where('l.quantity_returned', '>', 0), 'l')->select($columns)->get();
        $own = $this->withProduct($this->inPeriod($this->transactions('purchase_return'))->whereNull('t.return_parent_id')
            ->join('purchase_lines as l', 'l.transaction_id', '=', 't.id')->where('l.quantity_returned', '>', 0), 'l')->select($columns)->get();

        return array_merge($this->price($linked->concat($own), 'purchase_return'), $this->expenses('expense_refund'));
    }

    protected function expenses($type)
    {
        $rows = $this->inPeriod($this->transactions($type))->where('t.tax_amount', '>', 0)
            ->leftJoin('contacts as c', 'c.id', '=', 't.contact_id')
            ->leftJoin('expense_categories as ec', 'ec.id', '=', 't.expense_category_id')
            ->select(array_merge($this->docColumns(), ['ec.name as product']))->orderBy('t.transaction_date')->get();

        $out = [];
        foreach ($rows as $r) {
            [$sd, $vat, $rate] = $this->splitTax($r->order_tax_id, (float) $r->order_tax);
            $out[] = $this->line($r, [
                'key' => $type.':'.$r->tid, 'variation_id' => null, 'stock' => false, 'unit' => '', 'qty' => null,
                'name' => $r->product ?: 'খরচ', 'value' => (float) $r->final_total - (float) $r->order_tax,
                'sd' => $sd, 'vat' => $vat, 'rate' => $rate,
            ]);
        }

        return $out;
    }

    /** Adds value, SD and VAT to raw lines. */
    protected function price($rows, $kind)
    {
        $out = [];
        foreach ($rows as $r) {
            $qty = (float) $r->qty;
            $part_of_combo = ($r->children_type ?? '') === 'combo'; // the price is on the combo itself
            $inc = $part_of_combo ? 0.0 : (float) $r->unit_price_inc_tax * $qty;
            $line_tax = $part_of_combo ? 0.0 : (float) $r->item_tax * $qty;
            $value = $inc - $line_tax;

            [$sd, $vat, $rate] = $this->splitTax($r->tax_id, $line_tax);

            if (! empty($r->order_tax_id) && (float) $r->order_tax > 0) {
                // tax on the whole invoice: share the amount after discount, and its tax, over the lines
                $before = (float) $r->total_before_tax;
                $discount = $r->discount_type === 'percentage' ? $before * (float) $r->discount_amount / 100 : (float) $r->discount_amount;
                $kept = $before > 0 ? max(0, $before - $discount) / $before : 0;
                [$osd, $ovat, $orate] = $this->splitTax($r->order_tax_id, $before > 0 ? (float) $r->order_tax * $inc / $before : 0);
                $value *= $kept;
                $sd += $osd;
                $vat += $ovat;
                $rate = $line_tax > 0 ? $rate : $orate;
            }

            $variation = $r->p_type === 'variable' && ! empty($r->variation) ? ' - '.$r->variation : '';
            $out[] = $this->line($r, [
                'key' => $kind.':'.$r->line_id, 'variation_id' => $r->variation_id, 'stock' => (bool) $r->enable_stock,
                'unit' => (string) $r->unit, 'qty' => $qty, 'name' => $r->product.$variation,
                'value' => $value, 'sd' => $sd, 'vat' => $vat, 'rate' => $rate, 'combo_part' => $part_of_combo,
            ]);
        }

        return $out;
    }

    protected function line($r, array $extra)
    {
        $bin = trim((string) $r->bin);

        return $extra + [
            'tid' => $r->tid,
            'date' => $r->date,
            'doc' => $r->invoice_no ?: $r->ref_no,
            'party' => trim($r->c_business ?: $r->c_name ?: ''),
            'address' => implode(', ', array_filter([$r->address_line_1, $r->address_line_2, $r->city, $r->state])),
            'bin' => $bin,
            'export' => (bool) $r->is_export,
            'combo_part' => false,
        ];
    }

    /**
     * Every stock movement of the given variations up to the end of the month, one variation at a
     * time and in date order.
     */
    protected function movements(array $variation_ids)
    {
        $transfers = $this->locations !== 'all'; // inside the whole business transfers cancel out
        $pick = function ($q, $kind, $qty, $value) {
            return $q->selectRaw("l.variation_id, t.transaction_date as date, ? as kind, l.id as line_id, $qty as qty, $value as value", [$kind]);
        };
        $until = fn ($q) => $q->where('t.transaction_date', '<', $this->end)->whereIn('l.variation_id', $variation_ids);
        $lines = fn ($types, $table, $on = 't.id') => $until($this->transactions($types)->join("$table as l", 'l.transaction_id', '=', $on));
        // cost after an invoice-level discount
        $net = "l.purchase_price * CASE WHEN t.total_before_tax > 0 THEN GREATEST(0, 1 - (CASE WHEN t.discount_type = 'percentage' THEN COALESCE(t.discount_amount,0) / 100 ELSE COALESCE(t.discount_amount,0) / t.total_before_tax END)) ELSE 1 END";

        $q = $pick($lines('purchase', 'purchase_lines')->where('t.status', 'received'), 'purchase', 'l.quantity', "l.quantity * $net");
        $q->unionAll($pick($lines('opening_stock', 'purchase_lines'), 'opening_stock', 'l.quantity', 'l.quantity * l.purchase_price'));
        $q->unionAll($pick($lines('sell', 'transaction_sell_lines')->where('t.status', 'final'), 'sell', '-l.quantity', 'NULL'));
        $q->unionAll($pick($lines('stock_adjustment', 'stock_adjustment_lines'), 'stock_adjustment', '-l.quantity', 'NULL'));
        $q->unionAll($pick($lines('sell_return', 'transaction_sell_lines', 't.return_parent_id')->where('l.quantity_returned', '>', 0), 'sell_return', 'l.quantity_returned', 'NULL'));
        $q->unionAll($pick($lines('purchase_return', 'purchase_lines', DB::raw('COALESCE(t.return_parent_id, t.id)'))->where('l.quantity_returned', '>', 0), 'purchase_return', '-l.quantity_returned', '-l.quantity_returned * l.purchase_price'));
        if ($transfers) {
            $q->unionAll($pick($lines('purchase_transfer', 'purchase_lines')->where('t.status', 'received'), 'transfer_in', 'l.quantity', 'l.quantity * l.purchase_price'));
            $q->unionAll($pick($lines('sell_transfer', 'transaction_sell_lines')->where('t.status', 'final'), 'transfer_out', '-l.quantity', 'NULL'));
        }

        return DB::query()->fromSub($q, 'm')->orderBy('variation_id')->orderBy('date')->orderByRaw('qty < 0')->orderBy('line_id')->cursor();
    }

    /** Variations that moved, were bought or were sold this month and have their stock counted. */
    protected function movedVariations()
    {
        $ids = [];
        $add = function ($types, $table, $on = 't.id', $returned = false) use (&$ids) {
            $q = $this->inPeriod($this->transactions($types))->join("$table as l", 'l.transaction_id', '=', $on)
                ->join('products as p', 'p.id', '=', 'l.product_id')->where('p.enable_stock', 1);
            if ($returned) {
                $q->where('l.quantity_returned', '>', 0);
            }
            foreach ($q->distinct()->pluck('l.variation_id') as $id) {
                $ids[$id] = $id;
            }
        };
        $add(['purchase', 'opening_stock'], 'purchase_lines');
        $add('sell', 'transaction_sell_lines');
        $add('stock_adjustment', 'stock_adjustment_lines');
        $add('sell_return', 'transaction_sell_lines', 't.return_parent_id', true);
        $add('purchase_return', 'purchase_lines', DB::raw('COALESCE(t.return_parent_id, t.id)'), true);
        if ($this->locations !== 'all') {
            $add('purchase_transfer', 'purchase_lines');
            $add('sell_transfer', 'transaction_sell_lines');
        }

        return array_values($ids);
    }

    /**
     * Running stock per variation: ['open' => [qty, value], 'rows' => [each movement of the month
     * with the balance before and after it]].
     */
    public function ledger()
    {
        $ids = $this->movedVariations();
        $names = DB::table('variations as v')->join('products as p', 'p.id', '=', 'v.product_id')->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->whereIn('v.id', $ids)->get(['v.id', 'p.name', 'p.type', 'v.name as variation', 'u.short_name'])->keyBy('id');

        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $current = null;
            $qty = $value = 0.0;
            foreach ($this->movements($chunk) as $m) {
                if ($m->variation_id !== $current) {
                    $current = $m->variation_id;
                    $qty = $value = 0.0;
                    $n = $names[$current] ?? null;
                    $out[$current] = [
                        'name' => $n ? $n->name.($n->type === 'variable' ? ' - '.$n->variation : '') : '',
                        'unit' => $n->short_name ?? '', 'open' => [0.0, 0.0], 'rows' => [],
                    ];
                }
                $before = [$qty, $value];
                $change = (float) $m->qty;
                // goods leave, and customer returns come back, at the average cost of that moment
                $average = $qty > 0 ? $value / $qty : ($out[$current]['last_cost'] ?? 0);
                $change_value = $m->value === null ? $change * $average : (float) $m->value;
                $qty = round($qty + $change, 4);
                $value = $qty == 0.0 ? 0.0 : $value + $change_value;
                if ($change != 0.0) {
                    $out[$current]['last_cost'] = $change_value / $change;
                }
                if ($m->date < $this->start->format('Y-m-d H:i:s')) {
                    $out[$current]['open'] = [$qty, $value];
                } else {
                    $out[$current]['rows'][] = ['key' => $m->kind.':'.$m->line_id, 'kind' => $m->kind, 'date' => $m->date, 'before' => $before, 'after' => [$qty, $value]];
                }
            }
        }
        $out = array_filter($out, fn ($v) => ! empty($v['rows']));
        uasort($out, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $out;
    }

    /**
     * Mushak-6.1 and 6.2 share one shape: a row per purchase (or sale), with everything that moved
     * the other way since the previous row gathered beside it, so each opening balance is the
     * closing balance above it.
     *
     * @param  string  $form  '6.1' or '6.2'
     */
    public function register61or62($form)
    {
        $buying = $form === '6.1';
        $kind = $buying ? 'purchase' : 'sell';
        $lines = [];
        foreach ($buying ? $this->purchases() : $this->sales() as $l) {
            $lines[$l['key']] = $l;
        }

        $rows = [];
        foreach ($this->ledger() as $item) {
            $own = array_values(array_filter($item['rows'], fn ($r) => $r['kind'] === $kind && isset($lines[$r['key']])));
            $final = end($item['rows'])['after'];
            $balance = $item['open'];
            foreach ($own as $i => $r) {
                $line = $lines[$r['key']];
                unset($lines[$r['key']]);
                if ($buying) {
                    // used = everything that left before the next purchase (or the end of the month)
                    $added = [$r['after'][0] - $r['before'][0], $r['after'][1] - $r['before'][1]];
                    $total = [$balance[0] + $added[0], $balance[1] + $added[1]];
                    $close = isset($own[$i + 1]) ? $own[$i + 1]['before'] : $final;
                } else {
                    $added = [$r['before'][0] - $balance[0], $r['before'][1] - $balance[1]];
                    $total = $r['before'];
                    $close = $r['after'];
                }
                $rows[] = $line + ['open' => $balance, 'added' => $added, 'sum' => $total, 'used' => [$total[0] - $close[0], $total[1] - $close[1]], 'close' => $close];
                $balance = $close;
            }
            if (abs($balance[0] - $final[0]) > 0.00005 || ! $own) {
                // stock moved but nothing was bought (6.1) or sold (6.2) after the last row
                $moved = [$final[0] - $balance[0], $final[1] - $balance[1]];
                $rows[] = [
                    'date' => end($item['rows'])['date'], 'name' => $item['name'], 'unit' => $item['unit'], 'no_doc' => true, 'open' => $balance,
                    'added' => $buying ? [0, 0] : $moved, 'sum' => $buying ? $balance : $final,
                    'used' => $buying ? [-$moved[0], -$moved[1]] : [0, 0], 'close' => $final,
                ];
            }
        }
        // services, expenses and items whose stock is not counted
        foreach ($lines as $l) {
            $rows[] = $l;
        }

        return $rows;
    }

    /** Mushak-6.2.1: one row per movement, purchases and sales in one book. */
    public function register621()
    {
        $lines = [];
        foreach (array_merge($this->purchases(), $this->sales()) as $l) {
            $lines[$l['key']] = $l;
        }

        $rows = [];
        foreach ($this->ledger() as $item) {
            foreach ($item['rows'] as $r) {
                $line = $lines[$r['key']] ?? ['date' => $r['date'], 'name' => $item['name'], 'unit' => $item['unit']];
                unset($lines[$r['key']]);
                $change = [$r['after'][0] - $r['before'][0], $r['after'][1] - $r['before'][1]];
                $is_sale = $r['kind'] === 'sell';
                $rows[] = $line + [
                    'kind' => $r['kind'], 'open' => $r['before'], 'added' => $is_sale ? null : $change,
                    'sum' => $is_sale ? $r['before'] : $r['after'], 'close' => $r['after'],
                ];
            }
        }
        foreach ($lines as $l) {
            $rows[] = $l + ['kind' => explode(':', $l['key'])[0]];
        }

        return $rows;
    }

    /**
     * The register as a printable table: columns, rows and totals.
     */
    public function table($form)
    {
        $q = fn ($pair, $unit) => $pair === null ? null : ['q' => $pair[0], 'unit' => $unit];
        $m = fn ($pair) => $pair === null ? null : ['m' => $pair[1]];
        $vq = 'পরিমাণ (একক)';
        $vm = 'মূল্য (সকল প্রকার কর ব্যতীত)';
        $party = ['নাম', 'ঠিকানা', 'নিবন্ধন/তালিকাভুক্তি/জাতীয় পরিচয়পত্র নং'];
        $who = fn ($r) => [$r['party'] ?? '', $r['address'] ?? '', $r['bin'] ?? ''];
        $data = [];

        if ($form === '6.2.1') {
            $columns = [
                [null, 'ক্রমিক সংখ্যা'], [null, 'তারিখ'],
                ['বিক্রয়যোগ্য পণ্যের প্রারম্ভিক জের', $vq], ['বিক্রয়যোগ্য পণ্যের প্রারম্ভিক জের', $vm],
                ['ক্রয়', $vq], ['ক্রয়', $vm], ['মোট পণ্য', $vq], ['মোট পণ্য', $vm],
                ['বিক্রেতার তথ্য', $party[0]], ['বিক্রেতার তথ্য', $party[1]], ['বিক্রেতার তথ্য', $party[2]],
                ['ক্রয় চালানপত্র/পণ্য ঘোষণার বিবরণ', 'নম্বর'], ['ক্রয় চালানপত্র/পণ্য ঘোষণার বিবরণ', 'তারিখ'],
                ['বিক্রীত/সরবরাহকৃত পণ্যের বিবরণ', 'বিবরণ'], ['বিক্রীত/সরবরাহকৃত পণ্যের বিবরণ', 'পরিমাণ'], ['বিক্রীত/সরবরাহকৃত পণ্যের বিবরণ', 'করযোগ্য মূল্য'],
                ['বিক্রীত/সরবরাহকৃত পণ্যের বিবরণ', 'সম্পূরক শুল্ক (যদি থাকে)'], ['বিক্রীত/সরবরাহকৃত পণ্যের বিবরণ', 'মূসক'],
                ['ক্রেতার তথ্য', $party[0]], ['ক্রেতার তথ্য', $party[1]], ['ক্রেতার তথ্য', $party[2]],
                ['বিক্রয় চালানপত্রের বিবরণ', 'নম্বর'], ['বিক্রয় চালানপত্রের বিবরণ', 'তারিখ'],
                ['পণ্যের প্রান্তিক জের', $vq], ['পণ্যের প্রান্তিক জের', $vm], [null, 'মন্তব্য'],
            ];
            $remarks = ['opening_stock' => 'প্রারম্ভিক স্টক', 'stock_adjustment' => 'স্টক সমন্বয়', 'sell_return' => 'ক্রেতার ফেরত', 'purchase_return' => 'সরবরাহকারীকে ফেরত', 'transfer_in' => 'ট্রান্সফার (আগত)', 'transfer_out' => 'ট্রান্সফার (প্রেরিত)', 'expense' => 'খরচ'];
            foreach ($this->register621() as $r) {
                $unit = $r['unit'];
                $sale = $r['kind'] === 'sell';
                $bought = in_array($r['kind'], ['purchase', 'expense']);
                $added = $r['added'] ?? ($bought && isset($r['value']) ? [$r['qty'], $r['value']] : null);
                $data[] = array_merge(
                    [['d' => $r['date']], $q($r['open'] ?? null, $unit), $m($r['open'] ?? null),
                        $added && $added[0] !== null ? $q($added, $unit) : null, $m($added), $q($r['sum'] ?? null, $unit), $m($r['sum'] ?? null)],
                    $bought ? array_merge($who($r), [$r['doc'], ['d' => $r['date']]]) : ['', '', '', '', ''],
                    [$r['name']],
                    $sale ? [$q([$r['qty']], $unit), ['m' => $r['value']], ['m' => $r['sd']], ['m' => $r['vat']]] : [null, null, null, null],
                    $sale ? array_merge($who($r), [$r['doc'], ['d' => $r['date']]]) : ['', '', '', '', ''],
                    [$q($r['close'] ?? null, $unit), $m($r['close'] ?? null), ! empty($r['combo_part']) ? 'কম্বোর অংশ' : ($remarks[$r['kind']] ?? '')]
                );
            }
            $total_columns = [15, 16, 17];

            return ['form' => $form, 'columns' => $columns, 'rows' => $data, 'totals' => $this->totals($data, $total_columns)];
        }

        $buying = $form === '6.1';
        if ($buying) {
            $g = ['মজুদ উপকরণের প্রারম্ভিক জের', 'বিক্রেতা/সরবরাহকারী', 'ক্রয়কৃত উপকরণ', 'মোট উপকরণের পরিমাণ', 'পণ্য প্রস্তুত/প্রক্রিয়াকরণে উপকরণের ব্যবহার', 'উপকরণের প্রান্তিক জের'];
            $columns = [
                [null, 'ক্রমিক সংখ্যা'], [null, 'তারিখ'], [$g[0], $vq], [$g[0], $vm],
                ['চালানপত্র/পণ্য ঘোষণা', 'নম্বর'], ['চালানপত্র/পণ্য ঘোষণা', 'তারিখ'],
                [$g[1], $party[0]], [$g[1], $party[1]], [$g[1], $party[2]],
                [$g[2], 'বিবরণ'], [$g[2], 'পরিমাণ'], [$g[2], $vm], [$g[2], 'সম্পূরক শুল্ক (যদি থাকে)'], [$g[2], 'মূসক'],
                [$g[3], $vq], [$g[3], $vm], [$g[4], $vq], [$g[4], $vm], [$g[5], $vq], [$g[5], $vm], [null, 'মন্তব্য'],
            ];
        } else {
            $g = ['উৎপাদিত পণ্য/সেবার প্রারম্ভিক জের', 'উৎপাদন', 'মোট উৎপাদিত পণ্য/সেবা', 'ক্রেতা/সরবরাহগ্রহীতা', 'চালানপত্রের বিবরণ', 'বিক্রীত/সরবরাহকৃত পণ্যের বিবরণ', 'পণ্যের প্রান্তিক জের'];
            $columns = [
                [null, 'ক্রমিক সংখ্যা'], [null, 'তারিখ'], [$g[0], $vq], [$g[0], $vm], [$g[1], $vq], [$g[1], $vm], [$g[2], $vq], [$g[2], $vm],
                [$g[3], $party[0]], [$g[3], $party[1]], [$g[3], $party[2]], [$g[4], 'নম্বর'], [$g[4], 'তারিখ'],
                [$g[5], 'বিবরণ'], [$g[5], 'পরিমাণ'], [$g[5], 'করযোগ্য মূল্য'], [$g[5], 'সম্পূরক শুল্ক (যদি থাকে)'], [$g[5], 'মূসক'],
                [$g[6], $vq], [$g[6], $vm], [null, 'মন্তব্য'],
            ];
        }
        foreach ($this->register61or62($form) as $r) {
            $unit = $r['unit'];
            $doc = empty($r['no_doc']);
            $goods = [$r['name'], $doc && $r['qty'] !== null ? $q([$r['qty']], $unit) : null, $doc ? ['m' => $r['value']] : null, $doc ? ['m' => $r['sd']] : null, $doc ? ['m' => $r['vat']] : null];
            $numbers = $doc ? [$r['doc'], ['d' => $r['date']]] : ['', ''];
            $open = [$q($r['open'] ?? null, $unit), $m($r['open'] ?? null)];
            $pair = fn ($k) => [$q($r[$k] ?? null, $unit), $m($r[$k] ?? null)];
            $note = ! empty($r['combo_part']) ? 'কম্বোর অংশ' : ($doc ? '' : ($buying ? 'এরপর নতুন ক্রয় নেই' : 'এরপর বিক্রয় নেই'));
            $data[] = $buying
                ? array_merge([['d' => $r['date']]], $open, $numbers, $who($r), $goods, $pair('sum'), $pair('used'), $pair('close'), [$note])
                : array_merge([['d' => $r['date']]], $open, $pair('added'), $pair('sum'), $who($r), $numbers, $goods, $pair('close'), [$note]);
        }

        return ['form' => $form, 'columns' => $columns, 'rows' => $data, 'totals' => $this->totals($data, $buying ? [11, 12, 13] : [15, 16, 17])];
    }

    /** Sums of the value, SD and VAT columns, keyed by column index in "columns". */
    protected function totals($data, array $columns)
    {
        $out = [];
        foreach ($columns as $c) {
            // data rows have no serial column, hence -1
            $out[$c] = array_sum(array_map(fn ($r) => $r[$c - 1]['m'] ?? 0, $data));
        }

        return $out;
    }

    /**
     * The part of Mushak-9.1 that comes from the app, plus things the user should look at.
     *
     * @param  bool  $trade  sales go to Note 8 (retail/wholesale/trade) instead of Notes 4 and 7
     * @param  bool  $credit  the business claims input tax credit
     */
    public function returnFigures($trade, $credit)
    {
        $n = array_fill_keys(['1a', '3a', '4a', '4b', '4c', '7a', '7b', '7c', '8a', '8b', '8c', '12a', '14a', '14b', '16a', '16b', '20a', '21a', '26', '31', '38', '39'], 0.0);
        $warn = ['no_bin_vat' => 0.0, 'no_bin_count' => 0, 'untaxed_sales' => 0.0, 'discount' => 0.0, 'cash_over_limit' => 0.0, 'cash_over_count' => 0];

        foreach ($this->sales() as $l) {
            if ($l['export']) {
                $n['1a'] += $l['value'];
            } elseif (abs($l['vat']) < 0.00005) {
                $n['3a'] += $l['value'];
                $warn['untaxed_sales'] += $l['value'];
            } else {
                $note = $trade ? '8' : (abs((float) $l['rate'] - self::STANDARD_RATE) < 0.001 ? '4' : '7');
                $n[$note.'a'] += $l['value'];
                $n[$note.'b'] += $l['sd'];
                $n[$note.'c'] += $l['vat'];
            }
        }

        $claimed = [];
        $no_bin = [];
        foreach ($this->purchases() as $l) {
            if ($l['bin'] === '') {
                $n['20a'] += $l['value'];
                if ($l['vat'] > 0) {
                    $warn['no_bin_vat'] += $l['vat'];
                    $no_bin[$l['tid']] = true;
                }
            } elseif (abs($l['vat']) < 0.00005) {
                $n['12a'] += $l['value'];
            } elseif (! $credit) {
                $n['21a'] += $l['value'];
            } else {
                $note = abs((float) $l['rate'] - self::STANDARD_RATE) < 0.001 ? '14' : '16';
                $n[$note.'a'] += $l['value'];
                $n[$note.'b'] += $l['vat'];
                $claimed[$l['tid']] = ($claimed[$l['tid']] ?? 0) + $l['vat'];
            }
        }
        $warn['no_bin_count'] = count($no_bin);

        foreach ($this->purchaseReturns() as $l) {
            // only VAT that was claimed has to be given back; SD on purchases is never claimed (Note 38 stays 0)
            if ($credit && $l['bin'] !== '') {
                $n['26'] += $l['vat'];
            }
        }
        foreach ($this->saleReturns() as $l) {
            $n['31'] += $l['vat'];
            $n['39'] += $l['sd'];
        }

        // purchases over 1 lakh with claimed VAT that were (partly) paid in cash: see Note 25
        foreach (array_chunk($claimed, 500, true) as $chunk) {
            $cash = DB::table('transactions as t')->join('transaction_payments as tp', 'tp.transaction_id', '=', 't.id')
                ->whereIn('t.id', array_keys($chunk))->where('t.final_total', '>', 100000)->where('tp.method', 'cash')->where('tp.is_return', 0)
                ->distinct()->pluck('t.id');
            foreach ($cash as $id) {
                $warn['cash_over_limit'] += $chunk[$id];
                $warn['cash_over_count']++;
            }
        }

        $warn['discount'] = (float) $this->inPeriod($this->transactions('sell'))->where('t.status', 'final')->whereNull('t.tax_id')->where('t.discount_amount', '>', 0)
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('transaction_sell_lines as l')->whereColumn('l.transaction_id', 't.id')->where('l.item_tax', '>', 0))
            ->selectRaw("SUM(CASE WHEN t.discount_type = 'percentage' THEN t.total_before_tax * t.discount_amount / 100 ELSE t.discount_amount END) as s")->value('s');

        return ['notes' => array_map(fn ($v) => round($v, 2), $n), 'warnings' => $warn];
    }

    /**
     * Fills in all 68 notes from the automatic figures and the typed-in amounts, with the formulas
     * of NBR's Mushak-9.1 user guide (v1.13).
     */
    public function calculate(array $auto, array $entries)
    {
        $n = $auto;
        foreach (self::ENTRY_KEYS as $k) {
            $n[$k] = round((float) ($entries[$k] ?? 0), 2);
        }
        foreach (self::MOVED_FROM as $to => $from) {
            $n[$to] = min($n[$to], max(0, $n[$from]));
            $n[$from] -= $n[$to];
        }
        $sum = function (array $keys) use (&$n) {
            return round(array_sum(array_map(fn ($k) => $n[$k] ?? 0, $keys)), 2);
        };

        $n['9a'] = $sum(['1a', '2a', '3a', '4a', '5a', '6a', '7a', '8a']);
        $n['9b'] = $sum(['4b', '5b', '6b', '7b', '8b']);
        $n['9c'] = $sum(['4c', '5c', '6c', '7c', '8c', '15s']);
        $n['23a'] = $sum(['10a', '11a', '12a', '13a', '14a', '15a', '16a', '17a', '18a', '19a', '20a', '21a', '22a']);
        $n['23b'] = $sum(['14b', '15b', '16b', '17b', '18b']);
        $n['28'] = $sum(['24', '25', '26', '27']);
        $n['33'] = $sum(['29', '30', '31', '32']);
        $n['34'] = round($n['9c'] - $n['23b'] + $n['28'] - $n['33'], 2);
        $n['36'] = round($n['9b'] + $n['38'] - $n['39'] - $n['40'], 2);
        // balance of the old (1991) law: at most 10% of the tax payable
        $n['56'] = $n['34'] > 0 ? round(min($n['54'], $n['34'] * 0.10), 2) : 0.0;
        $n['57'] = $n['36'] > 0 ? round(min($n['55'], $n['36'] * 0.10), 2) : 0.0;
        $n['35'] = round($n['34'] - $n['52'] - $n['56'], 2);
        $n['37'] = round($n['36'] - $n['53'] - $n['57'], 2);
        $n['50'] = $sum(['35', '41', '43', '44']);
        $n['51'] = $sum(['37', '42']);
        $n['65'] = round($n['58'] - $n['50'] - $n['67'], 2);
        $n['66'] = round($n['59'] - $n['51'] - $n['68'], 2);

        return $n;
    }
}
