<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "New booking at your property" — the email a hotel owner gets the moment one of their
 * rooms is booked and paid. Built and sent from BookingConfirmationMailer::sendOwnerCopies().
 */
class OwnerBookingReceivedMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $hotels = collect($this->data['lines'] ?? [])->pluck('hotel')->unique()->values();
        $where  = $hotels->count() === 1 ? $hotels->first() : 'your property';

        return new Envelope(
            subject: "New booking — {$where} · #{$this->data['reference']}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.owner-booking-received',
            with: ['d' => $this->data],
        );
    }
}
