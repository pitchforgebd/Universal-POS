<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fees received from subscribers. One subscription can be paid in parts, so what is
 * still owed is always package_price minus the payments recorded here.
 */
return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('subscription_payments')) {
            Schema::create('subscription_payments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('subscription_id');
                $table->unsignedInteger('business_id')->index();
                $table->decimal('amount', 22, 4);
                $table->string('method', 50)->nullable();
                $table->string('reference', 191)->nullable();
                $table->date('paid_on')->index();
                $table->text('note')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('subscription_id')->references('id')->on('subscriptions')->onDelete('cascade');
            });

            // Subscriptions approved before this table existed were paid when they were approved.
            DB::table('subscriptions')
                ->whereNull('deleted_at')
                ->where('status', 'approved')
                ->where('package_price', '>', 0)
                ->orderBy('id')
                ->each(function ($s) {
                    DB::table('subscription_payments')->insert([
                        'subscription_id' => $s->id,
                        'business_id' => $s->business_id,
                        'amount' => $s->package_price,
                        'method' => $s->paid_via,
                        'reference' => $s->payment_transaction_id,
                        'paid_on' => substr($s->created_at ?: $s->start_date, 0, 10),
                        'created_by' => $s->created_id,
                        'created_at' => $s->created_at,
                        'updated_at' => $s->created_at,
                    ]);
                });
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('subscriptions', 'payment_due_date')) {
                $table->date('payment_due_date')->nullable()->after('package_price');
            }
            if (! Schema::hasColumn('subscriptions', 'note')) {
                $table->text('note')->nullable()->after('payment_transaction_id');
            }
        });
    }

    public function down()
    {
        Schema::dropIfExists('subscription_payments');
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['payment_due_date', 'note']);
        });
    }
};
