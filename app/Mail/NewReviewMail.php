<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "A guest reviewed your property" — to the hotel owner. Built and sent from App\Services\Notify\ReviewMailer. */
class NewReviewMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "New review — {$this->data['rating']}/10 · {$this->data['hotel']}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-review', with: ['d' => $this->data]);
    }
}
