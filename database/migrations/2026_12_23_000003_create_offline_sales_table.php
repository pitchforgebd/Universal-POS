<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sales rung up while the internet was down. The unique uuid (made on the device) guarantees that
 * a sale sent twice, e.g. because the first answer got lost, is saved only once.
 */
return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('offline_sales')) {
            Schema::create('offline_sales', function (Blueprint $table) {
                $table->increments('id');
                $table->uuid('uuid')->unique();
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('transaction_id')->nullable()->index();
                $table->string('receipt_no', 40);
                $table->dateTime('sold_at');
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('offline_sales');
    }
};
