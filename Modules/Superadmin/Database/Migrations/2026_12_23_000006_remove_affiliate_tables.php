<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The affiliate programme was removed from the product. Tables that hold rows are kept.
 */
return new class extends Migration
{
    public function up()
    {
        $tables = array_filter(
            ['affiliate_commissions', 'affiliate_payouts', 'affiliate_referrals', 'affiliate_clicks', 'affiliates'],
            fn ($t) => Schema::hasTable($t)
        );
        foreach ($tables as $t) {
            if (DB::table($t)->exists()) {
                return;
            }
        }
        Schema::disableForeignKeyConstraints();
        foreach ($tables as $t) {
            Schema::drop($t);
        }
        Schema::enableForeignKeyConstraints();
        DB::table('system')->where('key', 'like', 'affiliate\_%')->delete();
        DB::table('migrations')->where('migration', 'like', '%affiliate%')->where('migration', 'not like', '%remove_affiliate%')->delete();
    }

    public function down()
    {
    }
};
