<?php

namespace App\Services\Notify;

use App\Mail\NewReviewMail;
use App\Models\ReviewSubmission;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The email a hotel owner gets when a guest leaves a review. The bell/real-time alert is sent by
 * VendorAlerts::review(); this adds the email. Never breaks the review that triggered it (own try/catch).
 */
class ReviewMailer
{
    public static function sendNewReview(ReviewSubmission $review): void
    {
        try {
            $review->loadMissing('booking.room.property.user', 'user');

            $property = $review->booking?->room?->property;
            $owner    = $property?->user;

            if (!$owner || !filled($owner->email)) {
                return;
            }

            $booking = $review->booking;
            $comment = trim((string) ($review->positive_comment ?: $review->negative_comment));

            // category scores (Staff, Cleanliness, ...) if they are stored
            $scores = [];
            try {
                $scores = DB::table('reviews')
                    ->join('review_categories', 'review_categories.id', '=', 'reviews.review_category_id')
                    ->where('reviews.review_submission_id', $review->id)
                    ->whereNull('reviews.deleted_at')
                    ->pluck('reviews.rating', 'review_categories.name')
                    ->map(fn ($r) => (float) $r)
                    ->toArray();
            } catch (\Throwable) {
                $scores = [];
            }

            Mail::to($owner->email, $owner->name)->send(new NewReviewMail([
                'hotel'   => $property->name ?: 'your property',
                'room'    => $booking?->room?->name,
                'dates'   => $booking ? Carbon::parse($booking->checkin)->format('d M Y') . ' → ' . Carbon::parse($booking->checkout)->format('d M Y') : null,
                'guest'   => $review->user?->name ?: 'A guest',
                'rating'  => (float) $review->overall_rating,
                'comment' => $comment,
                'scores'  => $scores,
                'cta_url' => rtrim((string) config('app.admin_url'), '/') . '/reviews',
                'app_name'=> 'Oystay',
            ]));
        } catch (\Throwable $e) {
            Log::warning('New-review email was not sent: ' . $e->getMessage());
        }
    }
}
