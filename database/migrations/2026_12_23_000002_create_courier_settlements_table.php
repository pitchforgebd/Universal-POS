<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Courier COD payouts: one row per payout received, linked to the parcels it covers.
 */
return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('courier_settlements')) {
            Schema::create('courier_settlements', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->string('courier', 20);
                $table->string('reference', 100)->nullable();
                $table->dateTime('settled_on');
                $table->string('method', 50);
                $table->unsignedInteger('account_id')->nullable();
                $table->decimal('total_collected', 22, 4)->default(0);
                $table->decimal('total_fee', 22, 4)->default(0);
                $table->decimal('other_charge', 22, 4)->default(0);
                $table->decimal('net_amount', 22, 4)->default(0);
                // expenses created for the courier's charges (one per business location)
                $table->text('expense_ids')->nullable();
                $table->text('note')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('courier_bookings', 'settlement_id')) {
            Schema::table('courier_bookings', function (Blueprint $table) {
                $table->unsignedInteger('settlement_id')->nullable()->index();
                $table->decimal('collected_amount', 22, 4)->nullable();
                $table->decimal('settled_fee', 22, 4)->nullable();
                $table->unsignedInteger('settlement_payment_id')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('courier_bookings', 'settlement_id')) {
            Schema::table('courier_bookings', function (Blueprint $table) {
                $table->dropColumn(['settlement_id', 'collected_amount', 'settled_fee', 'settlement_payment_id']);
            });
        }
        Schema::dropIfExists('courier_settlements');
    }
};
