<?php

namespace App\Utils;

use App\Business;
use App\BusinessLocation;
use App\Discount;
use App\SellingPriceGroup;
use App\TaxRate;
use App\Variation;
use App\VariationGroupPrice;

/**
 * What the offline POS keeps on the device: products with the price the normal POS would charge
 * (see ProductUtil::getSellLineRow and sale_pos/product_row), and the shop's total settings.
 */
class OfflinePosUtil
{
    protected $productUtil;

    protected $businessUtil;

    public function __construct(ProductUtil $productUtil, BusinessUtil $businessUtil)
    {
        $this->productUtil = $productUtil;
        $this->businessUtil = $businessUtil;
    }

    public function posSettings(Business $business)
    {
        return empty($business->pos_settings) ? $this->businessUtil->defaultPosSettings() : json_decode($business->pos_settings, true);
    }

    public function shop(Business $business, BusinessLocation $location)
    {
        $settings = $this->posSettings($business);
        $tax = ! empty($business->default_sales_tax) ? TaxRate::where('business_id', $business->id)->find($business->default_sales_tax) : null;

        return [
            'name' => $business->name,
            'location_id' => $location->id,
            'location' => $location->name,
            'address' => implode(', ', array_filter([$location->landmark, $location->city, $location->state])),
            'mobile' => $location->mobile,
            'tax_label' => $business->tax_label_1,
            'tax_number' => $business->tax_number_1,
            'currency' => session('currency')['symbol'] ?? '৳',
            'precision' => (int) ($business->currency_precision ?? 2),
            'rounding' => (float) ($settings['amount_rounding_method'] ?? 0),
            'allow_overselling' => ! empty($settings['allow_overselling']),
            // same defaults the POS opens with
            'discount' => ['type' => 'percentage', 'amount' => (float) $business->default_sales_discount],
            'tax' => ['id' => $tax->id ?? null, 'rate' => (float) ($tax->amount ?? 0)],
        ];
    }

    /**
     * Products that can be sold at the location. Combo products are left out: their stock
     * depends on their parts, which only the server can work out.
     */
    public function products(Business $business, BusinessLocation $location)
    {
        $precision = (int) ($business->currency_precision ?? 2);
        $inline_tax = $business->enable_inline_tax == 1;
        $rates = TaxRate::where('business_id', $business->id)->pluck('amount', 'id');

        $group_id = ! empty($location->selling_price_group_id)
            && SellingPriceGroup::where('business_id', $business->id)->active()->where('id', $location->selling_price_group_id)->exists()
            ? $location->selling_price_group_id : null;
        $group_prices = $group_id ? VariationGroupPrice::where('price_group_id', $group_id)->get()->keyBy('variation_id') : collect();

        $now = \Carbon::now()->toDateTimeString();
        $has_discounts = Discount::where('business_id', $business->id)->where('location_id', $location->id)->where('is_active', 1)
            ->where('starts_at', '<=', $now)->where('ends_at', '>=', $now)->exists();

        $rows = Variation::join('products as p', 'variations.product_id', '=', 'p.id')
            ->join('product_variations as pv', 'variations.product_variation_id', '=', 'pv.id')
            ->join('product_locations as pl', function ($join) use ($location) {
                $join->on('pl.product_id', '=', 'p.id')->where('pl.location_id', $location->id);
            })
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->leftJoin('variation_location_details as vld', function ($join) use ($location) {
                $join->on('vld.variation_id', '=', 'variations.id')->where('vld.location_id', $location->id);
            })
            ->where('p.business_id', $business->id)
            ->whereIn('p.type', ['single', 'variable'])
            ->where('p.is_inactive', 0)->where('p.not_for_selling', 0)
            ->orderBy('p.name')
            ->get(['variations.id as variation_id', 'variations.name as variation_name', 'variations.sub_sku', 'pv.name as pv_name', 'pv.is_dummy',
                'p.id as product_id', 'p.name', 'p.brand_id', 'p.category_id', 'p.tax as tax_id', 'p.enable_stock',
                'u.short_name as unit', 'u.allow_decimal', 'vld.qty_available',
                'variations.default_sell_price', 'variations.sell_price_inc_tax', ]);

        return $rows->map(function ($p) use ($business, $location, $precision, $inline_tax, $rates, $group_id, $group_prices, $has_discounts) {
            $exc = (float) $p->default_sell_price;
            $inc = (float) $p->sell_price_inc_tax;
            $rate = (float) ($rates[$p->tax_id] ?? 0);

            if ($group = $group_prices->get($p->variation_id)) {
                $price = $group->price_type == 'percentage' ? $inc * $group->price_inc_tax / 100 : (float) $group->price_inc_tax;
                if ($price > 0) {
                    $inc = $price;
                    $exc = $price / (1 + $rate / 100);
                }
            }
            if (! $inline_tax) {
                $inc = $exc;
                $rate = 0;
            }

            $exc = round($exc, $precision);
            $after = $exc;
            $discount = $has_discounts ? $this->productUtil->getProductDiscount($p, $business->id, $location->id, false, $group_id, $p->variation_id) : null;
            if (! empty($discount) && $discount->discount_amount > 0) {
                $after = $discount->discount_type == 'fixed' ? $exc - $discount->discount_amount : $exc * (100 - $discount->discount_amount) / 100;
                $inc = $after * (1 + $rate / 100);
            }
            $inc = round($inc, $precision);

            return [
                'id' => $p->variation_id,
                'name' => $p->is_dummy ? $p->name : $p->name.' ('.$p->pv_name.': '.$p->variation_name.')',
                'sku' => $p->sub_sku,
                'unit' => $p->unit,
                'decimal' => (bool) $p->allow_decimal,
                'stock' => $p->enable_stock ? (float) $p->qty_available : null,
                'price' => $inc,
                'unit_price' => $exc,
                'item_tax' => round($inc - $after, 4),
                'tax_id' => $inline_tax ? $p->tax_id : null,
                'discount_id' => $discount->id ?? null,
                'discount_type' => $discount->discount_type ?? 'fixed',
                'discount_amount' => (float) ($discount->discount_amount ?? 0),
            ];
        })->values();
    }
}
