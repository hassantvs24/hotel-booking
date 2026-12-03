<?php

namespace App\Services\Notify;

use App\Mail\ArrivalsTomorrowMail;
use App\Mail\CheckinReminderMail;
use App\Models\Booking;
use App\Models\Property;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The "arriving tomorrow" emails, sent alongside the existing bells from SendVendorReminders::arrivals.
 *  - the guest hears their stay starts tomorrow (once per booking, guarded by checkin_reminded_at)
 *  - the property's people get one list of tomorrow's arrivals (once a day, guarded by the bell dedup upstream)
 * Read-only except for setting checkin_reminded_at. Never throws — a mail hiccup must not stall the scheduler.
 */
class ArrivalMailer
{
    /** The guest's "your stay starts tomorrow". Deduped on checkin_reminded_at so it is sent at most once. */
    public static function guest(Booking $booking): void
    {
        try {
            if ($booking->checkin_reminded_at !== null) {
                return;
            }

            $booking->loadMissing('room.property', 'user');
            $guest = $booking->user;
            $property = $booking->room?->property;

            // mark first, so a send failure can never turn into an email every five minutes until midnight
            $booking->forceFill(['checkin_reminded_at' => now()])->saveQuietly();

            if (!$guest || !filled($guest->email) || !$property) {
                return;
            }

            $in  = Carbon::parse($booking->checkin);
            $out = Carbon::parse($booking->checkout);
            $nights = max(1, (int) round($in->copy()->startOfDay()->diffInDays($out->copy()->startOfDay())));
            $guests = (int) $booking->adult + (int) $booking->children;

            Mail::to($guest->email, $guest->name)->send(new CheckinReminderMail([
                'guest'         => $guest->name ?: 'there',
                'hotel'         => $property->name,
                'room'          => $booking->room?->name,
                'checkin'       => $in->format('D, d M Y'),
                'checkout'      => $out->format('D, d M Y'),
                'nights'        => $nights,
                'guests'        => $guests > 0 ? $guests : null,
                'booking_number'=> $booking->booking_number,
                'bookings_url'  => rtrim((string) config('app.frontend_url'), '/') . '/profile/bookings',
            ]));
        } catch (\Throwable $e) {
            Log::warning('Check-in reminder email not sent for booking ' . ($booking->booking_number ?? '?') . ': ' . $e->getMessage());
        }
    }

    /** One arrivals list to the given property user (already deduped once/day upstream by the bell). */
    public static function owner($user, Property $property, Collection $bookings): void
    {
        try {
            if (!$user || !filled($user->email) || $bookings->isEmpty()) {
                return;
            }

            $rows = $bookings->map(function (Booking $b) {
                $nights = max(1, (int) round(Carbon::parse($b->checkin)->startOfDay()->diffInDays(Carbon::parse($b->checkout)->startOfDay())));

                return [
                    'guest'  => $b->main_guest_name ?: $b->user?->name ?: 'A guest',
                    'room'   => $b->room?->name ?: 'Room',
                    'nights' => $nights,
                    'ref'    => $b->booking_number,
                ];
            })->values()->all();

            Mail::to($user->email, $user->name)->send(new ArrivalsTomorrowMail([
                'hotel'         => $property->name,
                'count'         => $bookings->count(),
                'rows'          => $rows,
                'dashboard_url' => rtrim((string) config('app.admin_url'), '/') . '/dashboard',
            ]));
        } catch (\Throwable $e) {
            Log::warning('Arrivals-tomorrow email not sent for property ' . $property->id . ': ' . $e->getMessage());
        }
    }
}
