<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Text stored before SafeText existed was never cleaned. This only looks; it changes nothing. */
class FindScripts extends Command
{
    protected $signature = 'pos:find-scripts';

    protected $description = 'List stored text that contains a script';

    public function handle()
    {
        $columns = DB::select("SELECT c.TABLE_NAME t, c.COLUMN_NAME c FROM information_schema.COLUMNS c JOIN information_schema.TABLES b ON b.TABLE_SCHEMA = c.TABLE_SCHEMA AND b.TABLE_NAME = c.TABLE_NAME
            WHERE c.TABLE_SCHEMA = DATABASE() AND b.TABLE_TYPE = 'BASE TABLE' AND c.DATA_TYPE IN ('varchar','text','mediumtext','longtext') AND c.TABLE_NAME NOT IN ('system','sessions','login_logs','jobs','failed_jobs','migrations')");
        $byTable = collect($columns)->groupBy('t');
        $found = 0;
        foreach ($byTable as $table => $cols) {
            foreach ($cols as $col) {
                $rows = DB::table($table)->where($col->c, 'regexp', '<(script|iframe|object|embed)|[[:space:]"\'/]on[a-z]{3,}[[:space:]]*=|^[[:space:]]*javascript:')->limit(20)->get();
                foreach ($rows as $row) {
                    $found++;
                    $this->line($table.'.'.$col->c.' #'.($row->id ?? '?').': '.mb_substr(preg_replace('/\s+/', ' ', $row->{$col->c}), 0, 120));
                }
            }
        }
        $this->info($found ? "$found found (at most 20 per column)." : 'Nothing found.');

        return 0;
    }
}
