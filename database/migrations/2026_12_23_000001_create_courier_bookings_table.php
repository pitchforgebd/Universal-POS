<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bangladesh courier booking (Steadfast, Pathao, RedX): per-business API settings and one row
 * per parcel booked for a sale.
 */
return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('business', 'courier_settings')) {
            Schema::table('business', function (Blueprint $table) {
                // encrypted JSON (API keys), see App\Business::$casts
                $table->text('courier_settings')->nullable();
            });
        }

        if (! Schema::hasTable('courier_bookings')) {
            Schema::create('courier_bookings', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('transaction_id')->index();
                $table->string('courier', 20);
                $table->string('merchant_order_id', 100)->nullable();
                $table->string('consignment_id', 100)->nullable()->index();
                $table->string('tracking_code', 100)->nullable();
                $table->string('status', 100)->nullable();
                $table->boolean('is_final')->default(0);
                $table->decimal('cod_amount', 22, 4)->default(0);
                $table->decimal('delivery_fee', 22, 4)->nullable();
                $table->string('recipient_name', 191)->nullable();
                $table->string('recipient_phone', 40)->nullable();
                $table->text('recipient_address')->nullable();
                $table->text('request')->nullable();
                $table->text('response')->nullable();
                $table->timestamp('status_checked_at')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('courier_bookings');
        if (Schema::hasColumn('business', 'courier_settings')) {
            Schema::table('business', function (Blueprint $table) {
                $table->dropColumn('courier_settings');
            });
        }
    }
};
