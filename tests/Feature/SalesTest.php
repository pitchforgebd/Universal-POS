<?php

namespace Tests\Feature;

use App\BusinessLocation;
use App\CashRegister;
use App\Contact;
use App\Product;
use App\Transaction;
use App\Variation;
use App\VariationLocationDetails;
use Tests\TestCase;

class SalesTest extends TestCase
{
    private $user;

    private $stock;

    private $product;

    private $variation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->shopAdmin();
        $id = $this->user->business_id;
        $this->product = Product::where('business_id', $id)->where('enable_stock', 1)->firstOrFail();
        $this->variation = Variation::where('product_id', $this->product->id)->firstOrFail();
        $this->stock = VariationLocationDetails::where('variation_id', $this->variation->id)->firstOrFail();
        if (! CashRegister::where('user_id', $this->user->id)->where('status', 'open')->exists()) {
            CashRegister::create(['business_id' => $id, 'user_id' => $this->user->id, 'status' => 'open', 'location_id' => $this->stock->location_id]);
        }
    }

    private function customer()
    {
        $customer = Contact::where('business_id', $this->user->business_id)->where('type', 'customer')->firstOrFail();
        $customer->update(['credit_limit' => null]);

        return $customer;
    }

    private function sell(array $change = [])
    {
        return $this->actingAs($this->user)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('/pos', array_merge([
            'location_id' => $this->stock->location_id, 'contact_id' => $this->customer()->id, 'status' => 'final',
            'discount_type' => 'fixed', 'discount_amount' => '10', 'tax_rate_id' => null, 'tax_calculation_amount' => 0,
            'shipping_charges' => 0, 'final_total' => 190, 'exchange_rate' => 1, 'change_return' => 0,
            'products' => [1 => ['product_type' => 'single', 'unit_price' => 100, 'line_discount_type' => 'fixed', 'line_discount_amount' => 0, 'item_tax' => 0, 'tax_id' => null, 'product_id' => $this->product->id, 'variation_id' => $this->variation->id, 'enable_stock' => 1, 'quantity' => 2, 'product_unit_id' => $this->product->unit_id, 'base_unit_multiplier' => 1, 'unit_price_inc_tax' => 100]],
            'payment' => [['amount' => 190, 'method' => 'cash']],
        ], $change));
    }

    public function test_pos_sale_takes_stock_and_money()
    {
        $before = (float) $this->stock->qty_available;
        $this->sell()->assertOk()->assertJson(['success' => 1]);

        $sale = Transaction::where('type', 'sell')->latest('id')->first();
        $this->assertSame($this->user->business_id, $sale->business_id);
        $this->assertEquals(190, $sale->final_total);
        $this->assertSame('paid', $sale->payment_status);
        $this->assertEquals($before - 2, $this->stock->fresh()->qty_available);
        $this->assertEquals(2, $sale->sell_lines()->sum('quantity'));
        $this->assertEquals(190, $sale->payment_lines()->sum('amount'));

        $this->actingAs($this->user)->get('/sells/'.$sale->id)->assertOk();
        $this->actingAs($this->user)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('/sells/'.$sale->id.'/print')->assertOk()->assertJson(['success' => 1]);
    }

    public function test_credit_sale_stays_due_and_delete_returns_stock()
    {
        $before = (float) $this->stock->qty_available;
        $this->sell(['payment' => [['amount' => 0, 'method' => 'cash']], 'is_credit_sale' => 1])->assertOk()->assertJson(['success' => 1]);
        $sale = Transaction::where('type', 'sell')->latest('id')->first();
        $this->assertSame('due', $sale->payment_status);

        $this->actingAs($this->user)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->delete('/pos/'.$sale->id)->assertOk();
        $this->assertNull(Transaction::find($sale->id));
        $this->assertEquals($before, $this->stock->fresh()->qty_available);
    }

    public function test_vat_on_a_sale_reaches_the_register()
    {
        $vat = \App\TaxRate::create(['business_id' => $this->user->business_id, 'name' => 'VAT 15%', 'amount' => 15, 'is_tax_group' => 0, 'created_by' => $this->user->id]);
        $register = fn () => collect(app(\App\Utils\VatRegisterUtil::class)->setScope($this->user->business_id, now())->sales())->sum('vat');
        $before = $register();
        $this->sell([
            'discount_amount' => '0', 'final_total' => 230,
            'products' => [1 => ['product_type' => 'single', 'unit_price' => 100, 'line_discount_type' => 'fixed', 'line_discount_amount' => 0, 'item_tax' => 15, 'tax_id' => $vat->id, 'product_id' => $this->product->id, 'variation_id' => $this->variation->id, 'enable_stock' => 1, 'quantity' => 2, 'product_unit_id' => $this->product->unit_id, 'base_unit_multiplier' => 1, 'unit_price_inc_tax' => 115]],
            'payment' => [['amount' => 230, 'method' => 'cash']],
        ])->assertJson(['success' => 1]);

        $sale = Transaction::where('type', 'sell')->latest('id')->first();
        $this->assertEquals(230, $sale->final_total);
        $line = $sale->sell_lines()->first();
        $this->assertEquals(15, $line->item_tax);
        $this->assertSame($vat->id, $line->tax_id);
        $this->assertEqualsWithDelta($before + 30, $register(), 0.01);
        $this->actingAs($this->user)->get('/reports/vat/register/6.2')->assertOk();
    }

    public function test_an_ended_plan_stops_sales()
    {
        $plans = \Modules\Superadmin\Entities\Subscription::where('business_id', $this->user->business_id);
        $util = app(\App\Utils\ModuleUtil::class);
        $this->assertTrue($util->isSubscribed($this->user->business_id));
        $count = Transaction::where('type', 'sell')->count();

        // inside the grace days the shop can still sell, afterwards not
        \App\System::updateOrCreate(['key' => 'grace_days'], ['value' => 3]);
        (clone $plans)->update(['is_trial' => 0, 'end_date' => now()->subDays(2)]);
        $this->assertTrue($util->isSubscribed($this->user->business_id));
        (clone $plans)->update(['end_date' => now()->subDays(4)]);
        $this->assertFalse($util->isSubscribed($this->user->business_id));
        $this->sell();
        $this->assertSame($count, Transaction::where('type', 'sell')->count());

        (clone $plans)->update(['end_date' => now()->addMonth()]);
        $this->sell()->assertJson(['success' => 1]);
    }

    public function test_purchase_adds_stock()
    {
        $before = (float) $this->stock->qty_available;
        $supplier = Contact::create(['business_id' => $this->user->business_id, 'type' => 'supplier', 'name' => 'Test supplier', 'mobile' => '01700000000', 'contact_id' => 'TS1', 'created_by' => $this->user->id]);
        $this->actingAs($this->user)->post('/purchases', [
            'contact_id' => $supplier->id, 'status' => 'received', 'location_id' => $this->stock->location_id,
            'transaction_date' => \Carbon::now()->format(($this->user->business->date_format ?: 'd/m/Y').($this->user->business->time_format == 12 ? ' h:i A' : ' H:i')),
            'exchange_rate' => 1, 'total_before_tax' => 500, 'final_total' => 500, 'discount_type' => '', 'discount_amount' => 0,
            'tax_id' => null, 'tax_amount' => 0, 'shipping_charges' => 0,
            'purchases' => [['product_id' => $this->product->id, 'variation_id' => $this->variation->id, 'quantity' => 5, 'product_unit_id' => $this->product->unit_id, 'pp_without_discount' => 100, 'discount_percent' => 0, 'purchase_price' => 100, 'purchase_price_inc_tax' => 100, 'item_tax' => 0, 'purchase_line_tax_id' => null, 'default_sell_price' => 120, 'profit_percent' => 20]],
            'payment' => [['amount' => 0, 'method' => 'cash']],
        ])->assertRedirect();
        $purchase = Transaction::where('type', 'purchase')->latest('id')->first();
        $this->assertNotNull($purchase, json_encode(session('status')));
        $this->assertSame('due', $purchase->payment_status);
        $this->assertEquals($before + 5, $this->stock->fresh()->qty_available);
    }
}
