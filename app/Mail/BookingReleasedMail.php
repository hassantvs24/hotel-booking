<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Your booking was cancelled — payment not received." To the guest when an unpaid booking is let go
 * after the hold window. Sent from App\Services\Notify\BookingAlerts::released.
 */
class BookingReleasedMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Booking cancelled — payment not received · #{$this->data['booking_number']}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-released', with: ['d' => $this->data]);
    }
}
