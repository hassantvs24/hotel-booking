<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Refund approved / declined / paid" — to the property's people and the admins when a refund changes state.
 * Sent from App\Services\Notify\VendorAlerts::refundChanged, alongside the existing bell. Read-only: it shows
 * the same figure the bell shows and computes no money of its own.
 */
class RefundStatusMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $label = $this->data['status_label'] ?? 'Refund update';   // "Refund approved" / "Refund declined" / "Refund paid"
        $hotel = $this->data['hotel'] ?? '';

        return new Envelope(subject: trim("{$label} — {$hotel}") . " · #{$this->data['booking_number']}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.refund-status', with: ['d' => $this->data]);
    }
}
