<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per SSLCommerz checkout attempt for a subscription. The amount is decided on
 * the server when the checkout starts; the gateway response is checked against it before
 * a subscription is created.
 */
class CreateSslcommerzPaymentsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('sslcommerz_payments')) {
            return;
        }

        Schema::create('sslcommerz_payments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('tran_id', 64)->unique();
            $table->integer('business_id')->unsigned()->index();
            $table->integer('package_id')->unsigned();
            $table->integer('user_id')->unsigned()->nullable();
            $table->string('coupon_code')->nullable();
            $table->decimal('amount', 22, 4);
            $table->string('currency', 8);
            // pending, paid, failed, cancelled
            $table->string('status', 16)->default('pending')->index();
            $table->string('val_id')->nullable();
            $table->string('bank_tran_id')->nullable();
            $table->string('card_type')->nullable();
            $table->integer('subscription_id')->unsigned()->nullable();
            $table->text('gateway_response')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sslcommerz_payments');
    }
}
