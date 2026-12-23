<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mushak-9.1 worksheets: one row per business and month. "figures" is only filled when the
 * return is marked as filed, so later edits to sales cannot change what was sent to NBR.
 */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('vat_returns')) {
            return;
        }
        Schema::create('vat_returns', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->date('period'); // first day of the month
            $table->text('entries')->nullable(); // amounts typed in by hand
            $table->longText('figures')->nullable();
            $table->dateTime('filed_at')->nullable();
            $table->string('reference', 100)->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'period']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('vat_returns');
    }
};
