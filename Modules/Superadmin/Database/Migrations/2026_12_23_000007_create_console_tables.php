<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Instalments, free trials, console staff, activity, follow-ups, support tickets,
 * notices, SMS log and the setup guide.
 */
return new class extends Migration
{
    public function up()
    {
        // Parts of a fee. They always add up to subscriptions.package_price, and payments fill them oldest first.
        $this->create('subscription_installments', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('subscription_id');
            $t->decimal('amount', 22, 4);
            $t->date('due_date');
            $t->timestamps();
            $t->foreign('subscription_id')->references('id')->on('subscriptions')->onDelete('cascade');
        });

        $this->create('saas_staff', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->unique();
            $t->text('permissions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
            $t->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // no foreign keys: the history stays when a shop or a staff member is deleted
        $this->create('saas_activities', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable()->index();
            $t->string('user_name', 191)->nullable();
            $t->string('action', 50)->index();
            $t->unsignedInteger('business_id')->nullable()->index();
            $t->string('business_name', 191)->nullable();
            $t->text('details')->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });

        $this->create('saas_notes', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('business_id');
            $t->text('note');
            $t->date('follow_up_on')->nullable()->index();
            $t->timestamp('done_at')->nullable();
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
            $t->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
        });

        $this->create('saas_tickets', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('business_id');
            $t->unsignedInteger('user_id');
            $t->string('subject', 191);
            $t->string('status', 20)->default('open')->index(); // open, answered, closed
            $t->timestamp('last_message_at')->nullable();
            $t->timestamps();
            $t->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
        });

        $this->create('saas_ticket_messages', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('ticket_id');
            $t->unsignedInteger('user_id')->nullable();
            $t->boolean('from_team')->default(false);
            $t->text('body');
            $t->string('image', 191)->nullable();
            $t->timestamps();
            $t->foreign('ticket_id')->references('id')->on('saas_tickets')->onDelete('cascade');
        });

        $this->create('saas_notices', function (Blueprint $t) {
            $t->increments('id');
            $t->text('message');
            $t->string('tone', 20)->default('info'); // info, warning
            $t->dateTime('starts_at');
            $t->dateTime('ends_at')->nullable();
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
        });

        $this->create('saas_sms_logs', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('business_id')->nullable()->index();
            $t->string('mobile', 30);
            $t->text('message');
            $t->boolean('ok')->default(false);
            $t->string('answer', 500)->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });

        if (! Schema::hasColumn('subscriptions', 'is_trial')) {
            Schema::table('subscriptions', function (Blueprint $t) {
                $t->boolean('is_trial')->default(false)->after('status');
            });
        }
        Schema::table('business', function (Blueprint $t) {
            if (! Schema::hasColumn('business', 'setup_hidden_at')) {
                $t->timestamp('setup_hidden_at')->nullable();
            }
            if (! Schema::hasColumn('business', 'test_receipt_at')) {
                $t->timestamp('test_receipt_at')->nullable();
            }
        });

        if (DB::table('system')->where('key', 'grace_days')->doesntExist()) {
            DB::table('system')->insert(['key' => 'grace_days', 'value' => '5']);
        }
    }

    protected function create($table, $columns)
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $columns);
        }
    }

    public function down()
    {
        foreach (['subscription_installments', 'saas_staff', 'saas_activities', 'saas_notes', 'saas_ticket_messages', 'saas_tickets', 'saas_notices', 'saas_sms_logs'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('subscriptions', fn (Blueprint $t) => $t->dropColumn('is_trial'));
        Schema::table('business', fn (Blueprint $t) => $t->dropColumn(['setup_hidden_at', 'test_receipt_at']));
        DB::table('system')->where('key', 'grace_days')->delete();
    }
};
