<?php

namespace App\Jobs;

use App\Mail\NewBookingNotificationMail;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNewBookingNotificationJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public $tries = 3;
    public $backoff = 10;

    public function __construct(public string $booking_id) {}

    public function handle(): void
    {
        return;
        //$booking = BookingService::getBookingInfoByBookingNo($this->bookingno);

        $booking = Booking::whereId($this->booking_id)->with(['agent', 'bookingSubRoutes', 'bookingCustomers'])->first()->toArray();
        //Log::debug($booking);

        if (!$booking) {
            Log::warning('Booking not found', ['bookingno' => $this->booking_id]);
            return;
        }

        $recipients = config('mail.booking_notification_emails');

        if (empty($recipients)) {
            Log::error('Booking notification emails not configured');
            return;
        }

        Log::info('Sending booking notification', [
            'bookingno' => $this->booking_id,
            'recipients' => $recipients
        ]);

        Mail::to($recipients)->send(
            new NewBookingNotificationMail($booking)
        );
    }
}
