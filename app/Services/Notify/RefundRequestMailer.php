<?php

namespace App\Services\Notify;

use App\Mail\NewRefundRequestMail;
use App\Models\RefundRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The email every admin gets when a guest submits a new refund request.
 * The bell alert is sent by the RefundRequested event (notifyAll); this adds the email beside it and
 * never breaks the refund request that triggered it (own try/catch). Admins only — the owner already
 * gets the bell, and the admin is who reviews the request.
 */
class RefundRequestMailer
{
    private const TIMEZONE = 'Asia/Dhaka';

    public static function toAdmins(RefundRequest $refund): void
    {
        try {
            $data = self::build($refund);

            if (!$data) {
                return;
            }

            User::admins()
                ->get(['id', 'name', 'email'])
                ->each(function (User $admin) use ($data) {
                    if (!filled($admin->email)) {
                        return;
                    }
                    Mail::to($admin->email, $admin->name)->send(new NewRefundRequestMail($data));
                });
        } catch (\Throwable $e) {
            Log::warning('New-refund-request admin email was not sent for refund ' . $refund->id . ': ' . $e->getMessage());
        }
    }

    public static function build(RefundRequest $refund): ?array
    {
        $refund->loadMissing(['booking.room.property', 'user']);

        $booking  = $refund->booking;
        if (!$booking) {
            return null;
        }

        $property = $booking->room?->property;
        $currency = $refund->currency ?: 'BDT';

        $money = fn ($v) => $currency . ' ' . (abs((float) $v - round((float) $v)) < 0.005
            ? number_format(round((float) $v))
            : number_format((float) $v, 2));

        $checkin  = $booking->checkin ? Carbon::parse($booking->checkin) : null;
        $checkout = $booking->checkout ? Carbon::parse($booking->checkout) : null;
        $dates = ($checkin && $checkout)
            ? $checkin->format('d M Y') . ' → ' . $checkout->format('d M Y')
            : null;

        $fee = (float) ($refund->cancellation_fee ?? 0);

        return [
            'guest'          => $refund->user?->name ?: ($booking->user?->name ?: 'A guest'),
            'hotel'          => $property?->name ?: 'A property',
            'room'           => $booking->room?->name,
            'booking_number' => $booking->booking_number,
            'refund_number'  => $refund->refund_number,
            'dates'          => $dates,
            'amount_text'    => $money($refund->requested_amount),
            'paid_text'      => $money($refund->original_amount ?? $booking->amount),
            'fee_text'       => $fee > 0 ? $money($fee) : null,
            'reason'         => $refund->reason_code ? (config("refund.reasons.{$refund->reason_code}") ?: null) : null,
            'reason_details' => $refund->reason_details,
            'requested_at'   => Carbon::parse($refund->requested_at ?? $refund->created_at)->setTimezone(self::TIMEZONE)->format('d M Y, g:i A'),
            'cta_url'        => rtrim((string) config('app.admin_url'), '/') . '/bookings/refunds',
        ];
    }
}
