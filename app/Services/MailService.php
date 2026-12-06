<?php

namespace App\Services;
use App\Support\Mail\DeferMail;
use Illuminate\Support\Facades\Mail;
class MailService
{
    /**
     * Send an email using a specified view and data
     *
     * @param string $recipient
     * @param string $subject
     * @param string $view
     * @param array $data
     * @return bool
     */

    public static function sendMail(string $recipient, string $subject, string $view, array $data): bool
    {
        // Deferred past the response (DeferMail) so a slow/dead mail server never blocks the
        // action that triggered it. The send itself is best-effort; failures are reported, not thrown.
        DeferMail::defer(function () use ($recipient, $subject, $view, $data) {
            Mail::send($view, $data, function ($message) use ($recipient, $subject) {
                $message->to($recipient)->subject($subject);
            });
        });

        return true;
    }
}
