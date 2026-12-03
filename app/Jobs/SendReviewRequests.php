<?php

namespace App\Jobs;

use App\Mail\ReviewRequestMail;
use App\Models\Booking;
use App\Models\ReviewSubmission;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * "How was your stay?" — one email per booking, a day or two after checkout, to guests who have not
 * reviewed yet. Runs daily. review_requested_at keeps it to exactly one email per booking.
 */
class SendReviewRequests implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function handle(): void
    {
        // the stay has ended (checkout day is over) but is recent — never chase very old bookings
        $from = Carbon::today()->subDays(3);
        $to   = Carbon::today()->subDay()->endOfDay();

        Booking::query()
            ->where('payment_status', 'paid')
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->whereNull('review_requested_at')
            ->whereBetween('checkout', [$from, $to])
            ->whereDoesntHave('reviewSubmission')   // not already reviewed
            ->with(['user', 'room.property'])
            ->chunkById(100, function ($bookings) {
                foreach ($bookings as $booking) {
                    // mark first, so a failure in sending never turns into a daily repeat
                    $booking->forceFill(['review_requested_at' => now()])->saveQuietly();

                    try {
                        $guest = $booking->user;

                        if (!$guest || !filled($guest->email)) {
                            continue;
                        }

                        $property = $booking->room?->property;

                        Mail::to($guest->email, $guest->name)->send(new ReviewRequestMail([
                            'guest'          => $guest->name ?: 'there',
                            'hotel'          => $property?->name ?: 'your stay',
                            'room'           => $booking->room?->name,
                            'dates'          => Carbon::parse($booking->checkin)->format('d M Y') . ' → ' . Carbon::parse($booking->checkout)->format('d M Y'),
                            'booking_number' => $booking->booking_number,
                            'review_url'     => rtrim((string) config('app.frontend_url'), '/') . '/profile/bookings',
                            'app_name'       => 'Oystay',
                        ]));
                    } catch (\Throwable $e) {
                        Log::warning('Review-request email was not sent for booking ' . $booking->booking_number . ': ' . $e->getMessage());
                    }
                }
            });
    }
}
