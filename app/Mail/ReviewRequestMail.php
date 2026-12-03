<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "How was your stay?" — to the guest after checkout. Built and sent from App\Jobs\SendReviewRequests. */
class ReviewRequestMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "How was your stay at {$this->data['hotel']}?");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.review-request', with: ['d' => $this->data]);
    }
}
