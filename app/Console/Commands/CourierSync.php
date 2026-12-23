<?php

namespace App\Console\Commands;

use App\CourierBooking;
use App\Utils\CourierUtil;
use Illuminate\Console\Command;

/**
 * Refreshes courier parcels that are still on their way, so delivered or cancelled parcels
 * update the sale's shipping status without anyone pressing "Check status".
 */
class CourierSync extends Command
{
    protected $signature = 'pos:courier-sync {--days=30 : Only parcels booked in the last N days}';

    protected $description = 'Refresh the status of open courier parcels (Steadfast, Pathao, RedX)';

    public function handle(CourierUtil $courierUtil)
    {
        $bookings = CourierBooking::where('is_final', 0)
            ->where('created_at', '>=', now()->subDays((int) $this->option('days')))
            ->orderBy('status_checked_at')
            ->limit(500)
            ->get();

        $updated = 0;
        $failed = 0;
        foreach ($bookings as $booking) {
            try {
                $before = $booking->status;
                $courierUtil->refresh($booking);
                if ($booking->status !== $before) {
                    $updated++;
                }
            } catch (\Throwable $e) {
                $failed++;
                $this->warn('#'.$booking->id.' '.$e->getMessage());
            }
        }

        $this->info("Checked {$bookings->count()} parcel(s): {$updated} changed, {$failed} failed.");

        return 0;
    }
}
