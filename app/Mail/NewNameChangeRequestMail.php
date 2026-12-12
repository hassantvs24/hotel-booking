<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "An owner wants to rename a property — please review" — to the admins when a name-change is requested.
 * The bell alert is sent inline by PropertyNameService::submit; this adds the email. Built and sent from
 * App\Services\Notify\PropertyNameMailer::toAdmins. Read-only: it only shows what the request already holds.
 */
class NewNameChangeRequestMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $new = $this->data['new_name'] ?? 'a property';

        return new Envelope(subject: "Name change to review — {$new}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-name-change-request', with: ['d' => $this->data]);
    }
}
