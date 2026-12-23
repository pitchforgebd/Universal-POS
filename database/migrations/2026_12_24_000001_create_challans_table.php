<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Delivery challans: one per sale, with the shop's own challan number and transport details.
 * A challan never changes stock or money. It goes away with its sale.
 */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('challans')) {
            return;
        }
        Schema::create('challans', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('transaction_id')->unique();
            $table->string('challan_no', 60);
            $table->date('challan_date');
            $table->string('receiver_name', 150)->nullable();
            $table->string('receiver_phone', 40)->nullable();
            $table->string('delivery_address', 500)->nullable();
            $table->string('vehicle_no', 60)->nullable();
            $table->string('driver_name', 100)->nullable();
            $table->string('driver_phone', 40)->nullable();
            $table->string('note', 500)->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'challan_no']);
            $table->index(['business_id', 'challan_date']);
            $table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('challans');
    }
};
