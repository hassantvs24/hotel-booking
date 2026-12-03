<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "Your stay starts tomorrow" — to the guest the evening before check-in. Sent from App\Jobs\SendVendorReminders::arrivals. */
class CheckinReminderMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your stay at {$this->data['hotel']} starts tomorrow");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.checkin-reminder', with: ['d' => $this->data]);
    }
}
