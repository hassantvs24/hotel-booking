<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The owner's decision email for a property name change they asked for: approved or turned down.
 * The bell alert is sent by PropertyNameService::tell(); this adds the email. One Mailable, both outcomes
 * (see $data['approved']). Built and sent from App\Services\Notify\PropertyNameMailer.
 */
class PropertyNameDecisionMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $name = $this->data['new_name'] ?? 'your property';

        $subject = ($this->data['approved'] ?? false)
            ? "Your new name is live — {$name}"
            : "Name change not accepted — {$name}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.property-name-decision', with: ['d' => $this->data]);
    }
}
