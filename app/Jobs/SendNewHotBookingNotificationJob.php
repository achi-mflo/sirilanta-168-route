<?php

namespace App\Jobs;

use App\Mail\NewHotBookingNotificationMail;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNewHotBookingNotificationJob implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $backoff = 10;

    public function __construct(public string $booking_id) {}

    public function handle(): void
    {
        //$booking = BookingService::getBookingInfoByBookingNo($this->bookingno);

        $booking = Booking::whereId($this->booking_id)->with(['agent', 'bookingSubRoutes', 'bookingCustomers'])->first()->toArray();
        //Log::debug($booking);

        if (!$booking) {
            Log::warning('Booking not found', ['bookingno' => $this->booking_id]);
            return;
        }

        $recipients = config('mail.booking_today_emails');

        if (empty($recipients)) {
            Log::error('Booking notification emails not configured');
            return;
        }

        Log::info('Sending booking notification', [
            'bookingno' => $this->booking_id,
            'recipients' => $recipients
        ]);

        Mail::to($recipients)->send(
            new NewHotBookingNotificationMail($booking)
        );
    }
}
