<?php

namespace App\Console\Commands;

use App\System;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Checks whether this installation is ready to take real customers and says how to fix
 * anything that is not. Run it on the live server: php artisan pos:go-live-check
 */
class GoLiveCheck extends Command
{
    protected $signature = 'pos:go-live-check';

    protected $description = 'Checks production settings (environment, HTTPS, scheduler, email, backups, payments) and explains what to fix';

    protected $rows = [];

    protected $failed = 0;

    public function handle()
    {
        $env = config('app.env');
        $url = (string) config('app.url');

        $this->check('Environment', in_array($env, ['live', 'production']), "APP_ENV=\"{$env}\"",
            'Set APP_ENV="live" in .env (scheduled reminders and backups only run in live/production).');

        $this->check('Debug mode off', ! config('app.debug'), config('app.debug') ? 'APP_DEBUG=true' : 'APP_DEBUG=false',
            'Set APP_DEBUG="false" so customers never see error details.');

        $this->check('App key', ! empty(config('app.key')), empty(config('app.key')) ? 'missing' : 'set',
            'Run php artisan key:generate once.');

        $this->check('HTTPS address', str_starts_with($url, 'https://'), $url ?: 'APP_URL empty',
            'Install an SSL certificate and set APP_URL="https://your-domain". SSLCommerz needs HTTPS to send customers back.');

        $this->check('Secure cookies', ! str_starts_with($url, 'https://') || config('session.secure'), config('session.secure') ? 'on' : 'off',
            'With HTTPS, set SESSION_SECURE_COOKIE=true.', 'warn');

        try {
            DB::connection()->getPdo();
            $db_ok = true;
        } catch (\Throwable $e) {
            $db_ok = false;
        }
        $this->check('Database', $db_ok, $db_ok ? 'connected' : 'cannot connect', 'Check DB_HOST, DB_DATABASE, DB_USERNAME and DB_PASSWORD.');

        $writable = is_writable(storage_path()) && is_writable(base_path('bootstrap/cache'));
        $this->check('Folders writable', $writable, $writable ? 'storage, bootstrap/cache' : 'not writable',
            'Give the web server user write access to storage/ and bootstrap/cache/.');

        $last_run = Cache::get('scheduler_last_run');
        $recent = $last_run && now()->diffInMinutes(\Carbon\Carbon::parse($last_run)) <= 5;
        $this->check('Scheduler running', $recent, $last_run ? 'last run '.$last_run : 'never ran',
            'Add this cron job on the server: * * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1');

        $mail_host = (string) config('mail.mailers.smtp.host');
        $mail_ok = config('mail.default') !== 'log' && $mail_host !== '' && ! str_contains($mail_host, 'mailtrap');
        $this->check('Email sending', $mail_ok, config('mail.default').' / '.($mail_host ?: 'no host'),
            'Set real SMTP details (MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS) in Superadmin settings or .env.', 'warn');

        $dump_path = config('database.connections.mysql.dump.dump_binary_path');
        $dump_bin = $dump_path ? rtrim($dump_path, '/\\').DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'mysqldump.exe' : 'mysqldump') : null;
        $dump_ok = $dump_bin ? file_exists($dump_bin) : $this->onPath('mysqldump');
        $this->check('Backup tool (mysqldump)', $dump_ok, $dump_bin ?: 'looked on PATH',
            'Install the MySQL client tools, or set DB_DUMP_BINARY_PATH to the folder with mysqldump.');

        $backup_age = $this->latestBackupAgeHours();
        $this->check('Recent backup', $backup_age !== null && $backup_age <= 48,
            $backup_age === null ? 'no backup found' : 'latest '.round($backup_age).' hours ago',
            'Backups run daily at 01:30 once the scheduler runs. To make one now: php artisan backup:run', 'warn');

        $ssl_ok = ! empty(config('sslcommerz.store_id')) && ! empty(config('sslcommerz.store_password'));
        $this->check('SSLCommerz configured', $ssl_ok, $ssl_ok ? 'store '.config('sslcommerz.store_id') : 'not set',
            'Enter your SSLCommerz store ID and password in Superadmin > Super Admin Settings > Payment Gateways.', 'warn');
        if ($ssl_ok) {
            $live_store = ! config('sslcommerz.sandbox') && config('sslcommerz.store_id') !== 'testbox';
            $this->check('SSLCommerz live mode', $live_store, config('sslcommerz.sandbox') ? 'sandbox (test money)' : 'live',
                'Use your live store details and untick "Sandbox" before taking real payments.');
        }

        if (System::getProperty('enable_offline_payment')) {
            $details = trim((string) System::getProperty('offline_payment_details'));
            $this->check('Offline payment details', $details !== '', $details !== '' ? 'filled' : 'empty',
                'Write your bKash/Nagad/bank details in Superadmin > Payment Gateways > Offline payment details.', 'warn');
        }

        $this->check('Platform owner set', ! empty(config('constants.administrator_usernames')),
            config('constants.administrator_usernames') ?: 'ADMINISTRATOR_USERNAMES empty',
            'Set ADMINISTRATOR_USERNAMES to the SaaS owner username(s).');

        $this->table(['', 'Check', 'Current', 'How to fix'], $this->rows);

        if ($this->failed > 0) {
            $this->error($this->failed.' item(s) must be fixed before going live.');

            return 1;
        }

        $this->info('Ready to go live. Review any warnings above.');

        return 0;
    }

    /**
     * @param  string  $level  'fail' blocks going live, 'warn' is advice
     */
    protected function check($name, $ok, $current, $fix, $level = 'fail')
    {
        if (! $ok && $level === 'fail') {
            $this->failed++;
        }

        $this->rows[] = [
            $ok ? 'OK' : ($level === 'fail' ? 'FIX' : 'WARN'),
            $name,
            mb_strimwidth((string) $current, 0, 45, '...'),
            $ok ? '' : $fix,
        ];
    }

    protected function onPath($binary)
    {
        $finder = PHP_OS_FAMILY === 'Windows' ? 'where' : 'command -v';
        $out = @shell_exec($finder.' '.escapeshellarg($binary).' 2>'.(PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'));

        return ! empty(trim((string) $out));
    }

    protected function latestBackupAgeHours()
    {
        try {
            $disk = Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
            $files = collect($disk->allFiles(config('backup.backup.name')))->filter(fn ($f) => str_ends_with($f, '.zip'));
            if ($files->isEmpty()) {
                return null;
            }
            $latest = $files->map(fn ($f) => $disk->lastModified($f))->max();

            return (time() - $latest) / 3600;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
