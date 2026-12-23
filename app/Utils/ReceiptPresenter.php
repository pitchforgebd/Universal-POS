<?php

namespace App\Utils;

/**
 * Turns the receipt details object into ordered label/value rows, so every
 * invoice design shows the same fields and only the look differs.
 *
 * Values returned as "value" are ready to print (escaped where they came from
 * plain text fields, left as is where the layout settings allow HTML).
 */
class ReceiptPresenter
{
    private $rd;

    public function __construct($receipt_details)
    {
        $this->rd = $receipt_details;
    }

    private function get($key)
    {
        return $this->rd->{$key} ?? null;
    }

    /** Label without its trailing colon; the design decides on separators. */
    public static function label($label)
    {
        return trim(preg_replace('/\s*:\s*$/u', '', (string) $label));
    }

    private function row($label, $value, $type = '')
    {
        return ['label' => self::label($label), 'value' => $value, 'type' => $type];
    }

    /** Invoice number, dates, staff, table, repair, shipping and custom fields. */
    public function meta()
    {
        $rows = [];
        $rows[] = $this->row($this->get('invoice_no_prefix'), e($this->get('invoice_no')), 'strong');
        $rows[] = $this->row($this->get('date_label'), e($this->get('invoice_date')));

        if (! empty($this->get('due_date_label'))) {
            $rows[] = $this->row($this->get('due_date_label'), e($this->get('due_date')));
        }

        // shown when either the label or the value is set
        $pairs = [
            ['table_label', 'table'],
            ['service_staff_label', 'service_staff'],
            ['brand_label', 'repair_brand'],
            ['device_label', 'repair_device'],
            ['model_no_label', 'repair_model_no'],
            ['serial_no_label', 'repair_serial_no'],
            ['repair_status_label', 'repair_status'],
            ['repair_warranty_label', 'repair_warranty'],
        ];
        foreach ($pairs as $pair) {
            if (! empty($this->get($pair[0])) || ! empty($this->get($pair[1]))) {
                $rows[] = $this->row($this->get($pair[0]), e($this->get($pair[1])));
            }
        }

        if (! empty($this->get('sales_person_label'))) {
            $rows[] = $this->row($this->get('sales_person_label'), e($this->get('sales_person')));
        }
        if (! empty($this->get('commission_agent_label'))) {
            $rows[] = $this->row($this->get('commission_agent_label'), e($this->get('commission_agent')));
        }

        if (! empty($this->get('types_of_service'))) {
            $rows[] = $this->row($this->get('types_of_service_label'), e($this->get('types_of_service')));
            foreach ((array) $this->get('types_of_service_custom_fields') as $key => $value) {
                $rows[] = $this->row(e($key), e($value));
            }
        }

        for ($i = 1; $i <= 5; $i++) {
            if (! empty($this->get("shipping_custom_field_{$i}_label"))) {
                $rows[] = $this->row($this->get("shipping_custom_field_{$i}_label"), $this->get("shipping_custom_field_{$i}_value"));
            }
        }

        if (! empty($this->get('sale_orders_invoice_no'))) {
            $rows[] = $this->row(__('restaurant.order_no'), $this->get('sale_orders_invoice_no'));
        }
        if (! empty($this->get('sale_orders_invoice_date'))) {
            $rows[] = $this->row(__('lang_v1.order_dates'), $this->get('sale_orders_invoice_date'));
        }

        for ($i = 1; $i <= 4; $i++) {
            if (! empty($this->get("sell_custom_field_{$i}_value"))) {
                $rows[] = $this->row($this->get("sell_custom_field_{$i}_label"), $this->get("sell_custom_field_{$i}_value"));
            }
        }

        return $rows;
    }

    /** Extra lines under the customer block. */
    public function customer()
    {
        $rows = [];
        foreach ([['client_id_label', 'client_id'], ['customer_tax_label', 'customer_tax_number'], ['customer_rp_label', 'customer_total_rp']] as $pair) {
            if (! empty($this->get($pair[0]))) {
                $rows[] = $this->row($this->get($pair[0]), e($this->get($pair[1])));
            }
        }

        return $rows;
    }

    public function subHeadings()
    {
        $lines = [];
        for ($i = 1; $i <= 5; $i++) {
            if (! empty($this->get("sub_heading_line{$i}"))) {
                $lines[] = $this->get("sub_heading_line{$i}");
            }
        }

        return $lines;
    }

    /** Seller's tax numbers. */
    public function taxNumbers()
    {
        $rows = [];
        foreach ([1, 2] as $i) {
            if (! empty($this->get("tax_info{$i}"))) {
                $rows[] = $this->row($this->get("tax_label{$i}"), e($this->get("tax_info{$i}")));
            }
        }

        return $rows;
    }

    public function counts()
    {
        $rows = [];
        if (! empty($this->get('total_quantity_label'))) {
            $rows[] = $this->row($this->get('total_quantity_label'), e($this->get('total_quantity')));
        }
        if (! empty($this->get('total_items_label'))) {
            $rows[] = $this->row($this->get('total_items_label'), e($this->get('total_items')));
        }

        return $rows;
    }

    /**
     * Rows from subtotal down to (not including) the grand total.
     *
     * @param  bool  $before_tax  list prices before VAT and add the VAT of the lines below them
     */
    public function totals($before_tax = false)
    {
        $rows = [];

        // already taken off in the subtotal, so it goes above it and without a minus sign
        if (! empty($this->get('total_line_discount'))) {
            $rows[] = $this->row(self::label($this->get('line_discount_label')).' <small>('.__('sale.products').')</small>', e($this->get('total_line_discount')));
        }

        $before_tax = $before_tax && $this->get('subtotal_exc_tax') !== null;
        $rows[] = $this->row($this->get('subtotal_label'), e($before_tax ? $this->get('subtotal_exc_tax') : $this->get('subtotal')));

        if (! empty($this->get('total_exempt_uf'))) {
            $rows[] = $this->row(__('lang_v1.exempt'), e($this->get('total_exempt')));
        }
        if ($before_tax) {
            foreach ($this->taxes() as $tax) {
                $rows[] = $this->row($tax['label'], '(+) '.$tax['value']);
            }
        }
        if (! empty($this->get('shipping_charges'))) {
            $rows[] = $this->row($this->get('shipping_charges_label'), '(+) '.e($this->get('shipping_charges')));
        }
        if (! empty($this->get('packing_charge'))) {
            $rows[] = $this->row($this->get('packing_charge_label'), '(+) '.e($this->get('packing_charge')));
        }
        if (! empty($this->get('discount'))) {
            $rows[] = $this->row($this->get('discount_label'), '(-) '.e($this->get('discount')));
        }
        foreach ((array) $this->get('additional_expenses') as $key => $value) {
            $rows[] = $this->row(e($key), '(+) '.e($value));
        }
        if (! empty($this->get('reward_point_label'))) {
            $rows[] = $this->row($this->get('reward_point_label'), '(-) '.e($this->get('reward_point_amount')));
        }
        if (! empty($this->get('group_tax_details'))) {
            foreach ($this->get('group_tax_details') as $key => $value) {
                $rows[] = $this->row(e($key), '(+) '.e($value));
            }
        } elseif (! empty($this->get('tax'))) {
            $rows[] = $this->row($this->get('tax_label'), '(+) '.e($this->get('tax')));
        }
        if (! empty((float) $this->get('round_off_amount'))) {
            $rows[] = $this->row($this->get('round_off_label'), e($this->get('round_off')));
        }

        return $rows;
    }

    /** Payments, paid, due and older balances. */
    public function balance()
    {
        $rows = [];
        foreach ((array) $this->get('payments') as $payment) {
            $date = ! empty($payment['date']) ? ' <small>'.e($payment['date']).'</small>' : '';
            $rows[] = ['label' => e($payment['method']).$date, 'value' => e($payment['amount']), 'type' => 'payment'];
        }
        if (! empty($this->get('total_paid'))) {
            $rows[] = $this->row($this->get('total_paid_label'), e($this->get('total_paid')));
        }
        if (! empty($this->get('total_due')) && ! empty($this->get('total_due_label'))) {
            $rows[] = $this->row($this->get('total_due_label'), e($this->get('total_due')), 'strong');
        }
        if (! empty($this->get('total_previous_due'))) {
            $rows[] = $this->row($this->get('total_previous_due_label'), e($this->get('total_previous_due')));
        }
        if (! empty($this->get('all_due'))) {
            $rows[] = $this->row($this->get('all_bal_label'), e($this->get('all_due')), 'strong');
        }

        return $rows;
    }

    /** VAT by rate. The "Total Tax" row is left out when there is only one rate. */
    public function taxes()
    {
        $taxes = (array) $this->get('taxes');
        if (count($taxes) === 2) {
            unset($taxes[trans('lang_v1.total_tax')]);
        }
        $rows = [];
        foreach ($taxes as $key => $value) {
            $rows[] = $this->row(e($key), e($value));
        }

        return $rows;
    }

    /** Product name as one string. */
    public static function itemName($line)
    {
        return trim(implode(' ', array_filter([$line['name'] ?? '', $line['product_variation'] ?? '', $line['variation'] ?? ''], 'strlen')));
    }

    /** Small print under the product name, one entry per printed line (HTML). */
    public function itemNotes($line, $with_cat_code = true)
    {
        $notes = [];
        $codes = array_filter([
            $line['sub_sku'] ?? '',
            $line['brand'] ?? '',
            $with_cat_code ? ($line['cat_code'] ?? '') : '',
            $line['product_custom_fields'] ?? '',
        ], 'strlen');
        if (! empty($codes)) {
            $notes[] = e(implode(' · ', $codes));
        }

        $stock = [];
        if (! empty($line['lot_number'])) {
            $stock[] = e($line['lot_number_label'].': '.$line['lot_number']);
        }
        if (! empty($line['product_expiry'])) {
            $stock[] = e($line['product_expiry_label'].': '.$line['product_expiry']);
        }
        if (! empty($stock)) {
            $notes[] = implode(' · ', $stock);
        }

        $warranty = [];
        if (! empty($line['warranty_name'])) {
            $warranty[] = e($line['warranty_name']);
        }
        if (! empty($line['warranty_exp_date'])) {
            $warranty[] = \Carbon::createFromTimestamp(strtotime($line['warranty_exp_date']))->format(session('business.date_format', 'd/m/Y'));
        }
        if (! empty($line['warranty_description'])) {
            $warranty[] = e($line['warranty_description']);
        }
        if (! empty($warranty)) {
            $notes[] = implode(' · ', $warranty);
        }

        if (! empty($line['product_description'])) {
            $notes[] = $line['product_description'];
        }
        if (! empty($line['sell_line_note'])) {
            $notes[] = $line['sell_line_note'];
        }
        if ($this->hasBaseUnit($line)) {
            $notes[] = e('1 '.$line['units'].' = '.$line['base_unit_multiplier'].' '.$line['base_unit_name']);
        }

        return $notes;
    }

    public function hasBaseUnit($line)
    {
        return ! empty($this->get('show_base_unit_details')) && ! empty($line['quantity'])
            && isset($line['base_unit_multiplier']) && $line['base_unit_multiplier'] !== 1;
    }

    /** "2.00 Box x 12 = 24 Pc" */
    public static function baseUnitQuantity($line)
    {
        return $line['quantity'].' x '.$line['base_unit_multiplier'].' = '.$line['orig_quantity'].' '.$line['base_unit_name'];
    }

    /** VAT per unit that the before-VAT unit price does not include, e.g. "+ 65.22 VAT 15%". */
    public static function unitTax($line)
    {
        if (empty($line['tax_name']) || empty((float) ($line['tax_unformatted'] ?? 0))) {
            return '';
        }

        return '+ '.$line['tax'].' '.$line['tax_name'];
    }

    /** Discount of one line, e.g. "10.00 (5%)"; empty when there is none. */
    public static function itemDiscount($line)
    {
        if (empty((float) ($line['line_discount_uf'] ?? 0))) {
            return '';
        }

        return $line['total_line_discount'].(! empty($line['line_discount_percent']) ? ' ('.$line['line_discount_percent'].'%)' : '');
    }

    /** Money without a symbol, in the business's own format. */
    public function amount($value)
    {
        $currency = (array) $this->get('currency');

        return number_format((float) $value, (int) session('business.currency_precision', 2), $currency['decimal_separator'] ?? '.', $currency['thousand_separator'] ?? ',');
    }
}
