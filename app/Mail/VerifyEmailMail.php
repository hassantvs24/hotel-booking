<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "Confirm your email" — sent on sign-up and on resend. Built from the User model / EmailVerificationController. */
class VerifyEmailMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your email for Oystay');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verify-email', with: ['d' => $this->data]);
    }
}
