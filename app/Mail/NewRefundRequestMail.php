<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "A guest asked for a refund — please review" — to the admins when a new refund request is created.
 * The bell alert is sent by the RefundRequested event; this adds the email. Built and sent from
 * App\Services\Notify\RefundRequestMailer. Read-only: it shows the figures the request already holds.
 */
class NewRefundRequestMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $money = $this->data['amount_text'] ?? '';
        $booking = $this->data['booking_number'] ?? '';

        return new Envelope(subject: trim("New refund request — {$money}") . " · #{$booking}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-refund-request', with: ['d' => $this->data]);
    }
}
