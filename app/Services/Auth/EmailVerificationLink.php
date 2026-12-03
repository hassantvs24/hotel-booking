<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * The email-verification link, signed by us (not Laravel's signed routes, which depend on APP_URL and would
 * break with the dev port). The link lands on the guest site, which posts the four fields back to the API —
 * the same shape as the password-reset flow. The signature is an HMAC over id|hash|expires keyed with APP_KEY,
 * so nothing can be forged or replayed past its expiry, and sha1(email) ties a link to the address it was sent
 * to (change the email and old links stop working).
 */
class EmailVerificationLink
{
    /** How long a link stays good, in minutes */
    public static function ttlMinutes(): int
    {
        return (int) config('auth.verification.expire', 60);
    }

    /** The guest-site URL to put in the email */
    public static function urlFor(User $user): string
    {
        $expires = now()->addMinutes(self::ttlMinutes())->timestamp;
        $hash    = sha1($user->getEmailForVerification());

        $query = [
            'id'        => $user->getKey(),
            'hash'      => $hash,
            'expires'   => $expires,
            'signature' => self::sign($user->getKey(), $hash, $expires),
        ];

        return rtrim((string) config('app.frontend_url'), '/') . '/verify-email?' . http_build_query($query);
    }

    /**
     * Validate the four fields and return the user when they check out, or null with a reason.
     * @return array{status:string,user:?User} status: success-candidate|expired|invalid
     */
    public static function resolve($id, $hash, $expires, $signature): array
    {
        $expires = (int) $expires;

        // constant-time signature check first, so a bad link never even looks a user up
        $expected = self::sign($id, (string) $hash, $expires);

        if (!is_string($signature) || !hash_equals($expected, $signature)) {
            return ['status' => 'invalid', 'user' => null];
        }

        if ($expires < now()->timestamp) {
            return ['status' => 'expired', 'user' => null];
        }

        $user = User::find($id);

        // the link must match the address it was sent to (sha1 of the current email)
        if (!$user || !hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            return ['status' => 'invalid', 'user' => null];
        }

        return ['status' => 'success-candidate', 'user' => $user];
    }

    private static function sign($id, string $hash, int $expires): string
    {
        return hash_hmac('sha256', $id . '|' . $hash . '|' . $expires, (string) config('app.key'));
    }
}
