<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Every offer/bid email — one Mailable, the wording and the audience come in $data.
 * Built and sent from App\Services\Notify\BidMailer.
 */
class BidUpdateMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->data['subject']);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bid-update',
            with: ['d' => $this->data],
        );
    }
}
