<?php

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExpireBookingJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $bookingId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $booking = Booking::find($this->bookingId);


        // อาจถูกจ่ายเงินไปแล้ว
        if (! $booking || $booking->status !== 'DR') {
            return;
        }

        if (now()->lessThan($booking->expires_at)) {
            return;
        }

        $booking->update([
            'status' => 'EXPIRED'
        ]);
    }
}
