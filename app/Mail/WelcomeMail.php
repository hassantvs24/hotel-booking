<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "Welcome to Oystay" — a warm hello right after sign-up. Sent from RegisterController. */
class WelcomeMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to Oystay 👋');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.welcome', with: ['d' => $this->data]);
    }
}
