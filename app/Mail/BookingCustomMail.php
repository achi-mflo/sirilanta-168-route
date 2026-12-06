<?php

namespace App\Mail;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Throwable;

class BookingCustomMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public $booking;
    public $customMessage;
    public string $toEmail;

    public function __construct(string $toEmail, $booking, $customMessage)
    {
        $this->toEmail = $toEmail;
        $this->booking = $booking;
        $this->customMessage = $customMessage;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        EmailLog::create([
            'to_email' => $this->toEmail,
            'subject' => $this->customMessage,
            'status' => 'success'
        ]);

        return new Envelope(
            subject: 'Booking Custom Mail',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-custom',
            with: [
                'booking' => $this->booking,
                'customMessage' => $this->customMessage,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }


    public function failed(Throwable $exception)
    {
        EmailLog::create([
            'to_email'      => $this->toEmail,
            'subject'       => $this->customMessage,
            'status'        => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}
