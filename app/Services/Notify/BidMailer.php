<?php

namespace App\Services\Notify;

use App\Mail\BidUpdateMail;
use App\Models\RoomRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The email side of an offer/bid update. The bell/real-time alert is sent by BidAlerts/BidStatusNotification;
 * this adds an email for the guest and the hotel owner for the moments that are worth an inbox (money- or
 * time-critical). The admin already gets an email through AdminNotification, so admins are not handled here.
 *
 * Sending can never break the offer flow: BidAlerts wraps the call, and every send here is also swallowed.
 */
class BidMailer
{
    /** Guest gets an email for these offer moments */
    private const GUEST_EVENTS = [
        'accepted', 'auto_accepted', 'countered', 'declined',
        'expired', 'counter_lapsed', 'payment_lapsed',
        'pay_expiring', 'counter_expiring', 'room_taken',
    ];

    /** Hotel owner gets an email for these */
    private const OWNER_EVENTS = ['submitted', 'counter_accepted'];

    public static function maybeSend(User $user, RoomRequest $bid, string $event, string $audience, array $more = []): void
    {
        try {
            if ($audience === 'guest' && !in_array($event, self::GUEST_EVENTS, true)) return;
            if ($audience === 'owner' && !in_array($event, self::OWNER_EVENTS, true)) return;
            if (!in_array($audience, ['guest', 'owner'], true)) return;   // admins are emailed elsewhere
            if (!$user || !filled($user->email)) return;

            $bid->loadMissing('room.property', 'user');
            $data = self::build($user, $bid, $event, $audience, $more);

            Mail::to($user->email, $user->name)->send(new BidUpdateMail($data));
        } catch (\Throwable $e) {
            Log::warning('Offer email was not sent: ' . $e->getMessage());
        }
    }

    private static function build(User $user, RoomRequest $bid, string $event, string $audience, array $more): array
    {
        $isGuest = $audience === 'guest';
        $m       = BidMessages::for($bid, $event, $audience, $more);   // consistent wording with the bell

        $room     = $bid->room;
        $property = $room?->property;
        $nights   = max(1, (int) $bid->nights);
        $agreed   = (float) $bid->agreed_price;

        $frontend = rtrim((string) config('app.frontend_url'), '/');
        $adminUrl = rtrim((string) config('app.admin_url'), '/');

        // The friendly heading, icon, button and any highlight per moment
        [$heading, $icon, $ctaText, $highlight, $payTotal] = self::shape($event, $isGuest, $nights, $agreed, $more);

        return [
            'subject'   => $m['title'],
            'heading'   => $heading,
            'message'   => $m['body'],
            'icon'      => $icon,
            'is_guest'  => $isGuest,
            'hotel'     => $property?->name ?: 'the property',
            'room'      => $room?->name ?: 'Room',
            'dates'     => Carbon::parse($bid->check_in)->format('d M Y') . ' → ' . Carbon::parse($bid->check_out)->format('d M Y'),
            'nights'    => $nights,
            'listed'    => (float) ($room?->base_price ?? 0),
            'offer'     => (float) ($bid->discount_price ?? 0),
            'counter'   => (float) ($bid->counter_price ?? 0),
            'agreed'    => in_array($event, ['accepted', 'auto_accepted', 'counter_accepted'], true) ? $agreed : 0,
            // only a brand-new offer carries an "N of 3" — a counter or a reminder is the same offer, not a new one
            'bid_label' => $event === 'submitted' ? 'Offer ' . max(1, (int) $bid->bid_number) . ' of ' . RoomRequest::MAX_BIDS : null,
            'highlight' => $highlight,
            'pay_total' => $payTotal,
            'cta_url'   => $isGuest ? $frontend . '/profile/my-bids' : $adminUrl . '/bids',
            'cta_text'  => $ctaText,
            'app_name'  => 'Oystay',
        ];
    }

    /** @return array{0:string,1:string,2:string,3:string,4:float} heading, icon, ctaText, highlight(html), payTotal */
    private static function shape(string $event, bool $isGuest, int $nights, float $agreed, array $more): array
    {
        $subtotal = round($agreed * $nights);
        $payNote  = "The room price is <strong>BDT " . number_format($subtotal) . "</strong> for {$nights} night" . ($nights == 1 ? '' : 's') . "; VAT and service charge are added at payment.";

        return match ($event) {
            'accepted', 'auto_accepted' => [
                'Your offer was accepted 🎉', '&#10003;', 'Pay now',
                'Pay within the time shown in your account to confirm the booking — otherwise the room is released. ' . $payNote,
                (float) $subtotal,
            ],
            'pay_expiring' => [
                'Pay soon — your room is almost released', '&#9203;', 'Pay now',
                'Your accepted offer will be released in about ' . ($more['minutes'] ?? 30) . ' minutes if payment is not made. ' . $payNote,
                (float) $subtotal,
            ],
            'countered' => ['The hotel sent a counter offer', '&#8646;', 'View &amp; respond', '', 0],
            'counter_expiring' => ['Respond soon to the counter offer', '&#9203;', 'View &amp; respond',
                'The counter offer ends in about ' . ($more['minutes'] ?? 60) . ' minutes. Answer it before it lapses.', 0],
            'declined' => ['Your offer was declined', '&#10007;', 'Make another offer', '', 0],
            'expired' => ['Your offer expired', '&#8987;', 'Try again', '', 0],
            'counter_lapsed' => ['The counter offer expired', '&#8987;', 'Make another offer', '', 0],
            'payment_lapsed' => ['Your accepted offer was released', '&#8987;', 'Browse rooms',
                'The room was not paid for in time, so it has been released and is open to other guests again.', 0],
            'room_taken' => ['The room was booked by someone else', '&#8505;', 'Find another room',
                'This did not use up one of your offers — you can offer for another room.', 0],
            'submitted' => ['New offer on your room', '&#128236;', 'Review the offer',
                'A guest is offering below your listed price. Accept, counter, or decline it from your panel before it lapses.', 0],
            'counter_accepted' => ['The guest accepted your counter 🎉', '&#10003;', 'View booking',
                'They now have a short time to pay. You will get the "new booking" email once they do.', 0],
            default => ['Offer update', '', $isGuest ? 'View my offers' : 'View offers', '', 0],
        };
    }
}
