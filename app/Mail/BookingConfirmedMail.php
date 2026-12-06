<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BookingConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public $customer_name;
    public $ticketno;
    public $bookingno;

    public function __construct($customer_name, $ticketno, $bookingno = null)
    {
        $this->customer_name = $customer_name;
        $this->ticketno = $ticketno;
        $this->bookingno = $bookingno;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $recipients = config('mail.booking_notification_emails');

        return new Envelope(
            subject: 'Tigerline Ferry Booking Confirmation (Ticket Number : ' . $this->ticketno . ')',
            cc: $recipients
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-confirmed',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        if (empty($this->bookingno)) {
            return [];
        }

        try {
            // สร้าง URL สำหรับ PDF ticket
            $pdfUrl = 'https://app.sirilanta.com/p/ticket/' . $this->bookingno;

            // โหลด PDF จาก URL
            $response = Http::timeout(30)->get($pdfUrl);

            if ($response->successful()) {
                // สร้าง temporary file
                $tempFile = tempnam(sys_get_temp_dir(), 'ticket_') . '.pdf';
                file_put_contents($tempFile, $response->body());

                // ลงทะเบียนให้ลบไฟล์หลังจาก script จบการทำงาน
                register_shutdown_function(function () use ($tempFile) {
                    if (file_exists($tempFile)) {
                        @unlink($tempFile);
                    }
                });

                return [
                    Attachment::fromPath($tempFile)
                        ->as($this->ticketno . '.pdf')
                        ->withMime('application/pdf'),
                ];
            }
        } catch (\Exception $e) {
            // Log error but don't fail the email
            Log::error('Failed to attach PDF to booking confirmation email: ' . $e->getMessage());
        }

        return [];
    }
}
