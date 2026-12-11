<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "A new property was submitted — please review" — to the admins when an owner applies to list a property.
 * The bell alert is sent inline by PropertyDraftController::submit; this adds the email. Built and sent from
 * App\Services\Notify\PropertyRequestMailer. Read-only: it only shows what the application already holds.
 */
class NewPropertyRequestMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $title = $this->data['title'] ?? 'A property';

        return new Envelope(subject: "New property application — {$title}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-property-request', with: ['d' => $this->data]);
    }
}
