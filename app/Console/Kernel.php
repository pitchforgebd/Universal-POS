<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $env = config('app.env');
        $email = config('mail.username');

        // heartbeat: lets 'php artisan pos:go-live-check' confirm the server cron runs schedule:run
        $schedule->call(function () {
            \Illuminate\Support\Facades\Cache::forever('scheduler_last_run', now()->toDateTimeString());
        })->everyMinute()->name('scheduler-heartbeat');

        $schedule->command('passport:purge')->dailyAt('03:10');
        $schedule->call(function () {
            \App\LoginLog::where('created_at', '<', now()->subDays(\App\LoginLog::KEEP_DAYS))->delete();
        })->dailyAt('03:20')->name('prune-login-logs');

        // 'live' is this app's original name for production; 'production' is Laravel's standard one
        if (in_array($env, ['live', 'production'])) {
            //Scheduling backup, specify the time when the backup will get cleaned & time when it will run.
            
            $schedule->command('backup:clean')->daily()->at('01:00');
            $schedule->command('backup:run')->daily()->at('01:30');


            //Schedule to create recurring invoices
            $schedule->command('pos:generateSubscriptionInvoices')->dailyAt('23:30');
            $schedule->command('pos:updateRewardPoints')->dailyAt('23:45');

            $schedule->command('pos:autoSendPaymentReminder')->dailyAt('8:00');

            $schedule->command('pos:generateRecurringExpense')->dailyAt('02:00');

            // courier parcels: mark delivered / cancelled sales
            $schedule->command('pos:courier-sync')->hourly()->withoutOverlapping();

        }

        if ($env === 'demo') {
            //IMPORTANT NOTE: This command will delete all business details and create dummy business, run only in demo server.
            $schedule->command('pos:dummyBusiness')
                    ->cron('0 */3 * * *')
                    //->everyThirtyMinutes()
                    ->emailOutputTo($email);
        }
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
