<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "N guests arrive tomorrow" — the evening before, to the property's owner/staff. Sent from App\Jobs\SendVendorReminders::arrivals. */
class ArrivalsTomorrowMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $n = (int) ($this->data['count'] ?? 0);
        $word = $n === 1 ? 'guest arrives' : 'guests arrive';

        return new Envelope(subject: "{$n} {$word} tomorrow — {$this->data['hotel']}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.arrivals-tomorrow', with: ['d' => $this->data]);
    }
}
