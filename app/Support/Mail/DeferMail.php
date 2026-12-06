<?php

namespace App\Support\Mail;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Send email WITHOUT ever blocking (or breaking) the user's action.
 *
 * Email is a secondary, best-effort side effect. During an HTTP request the delivery is pushed onto
 * the database queue and the request returns immediately — a slow or dead mail server can never hold
 * up, or fail, the action the user is waiting on. The queued mail is sent later by a worker; here that
 * worker is the per-minute scheduler draining the queue (see routes/console.php), so no always-on
 * worker process is required.
 *
 * ONLY mail is routed to the queue (onConnection('database')). The app's default queue connection is
 * left untouched, so bells, broadcasts and every other ShouldQueue job keep their current behaviour.
 *
 * In the console (the queue worker itself, scheduler jobs, artisan commands) there is no response to
 * protect, so delivery happens inline. Every send is wrapped so a failure (or a hang that hits the
 * SMTP timeout) is reported, never thrown — email problems stay invisible to the user.
 */
class DeferMail
{
    /** The queue connection mail is routed to (the database queue drained by the scheduler). */
    private const CONNECTION = 'database';

    /** Convenience for the common Mail::to($address, $name)->send($mailable) case. */
    public static function send(mixed $to, ?string $name, Mailable $mailable): void
    {
        self::defer(fn () => Mail::to($to, $name)->send($mailable));
    }

    /** Queue any mail-sending callable (or run it inline on the console). */
    public static function defer(callable $deliver): void
    {
        $guarded = function () use ($deliver) {
            try {
                $deliver();
            } catch (\Throwable $e) {
                report($e);   // best-effort: an email problem must never surface to the user
            }
        };

        // The worker / scheduler / any CLI command: no HTTP response to protect — send now.
        if (app()->runningInConsole()) {
            $guarded();

            return;
        }

        // HTTP request: hand the delivery to the database queue and return at once. afterCommit() makes
        // sure a send started inside a DB transaction only runs once that transaction has committed.
        dispatch($guarded)->onConnection(self::CONNECTION)->afterCommit();
    }
}
