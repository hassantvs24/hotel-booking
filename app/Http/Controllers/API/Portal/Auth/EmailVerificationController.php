<?php

namespace App\Http\Controllers\API\Portal\Auth;

use App\Http\Controllers\BaseController;
use App\Services\Auth\EmailVerificationLink;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Email verification for the guest site. The link in the email lands on the SPA, which posts the four signed
 * fields here (verify). A signed-in guest can ask for a fresh link (resend). Nothing in the app is blocked for
 * an unverified account yet — this only records that the address is confirmed.
 */
class EmailVerificationController extends BaseController
{
    /** POST /auth/verify-email — the guest site hands back what the email link carried. Public (the link is the proof). */
    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id'        => ['required'],
            'hash'      => ['required', 'string'],
            'expires'   => ['required'],
            'signature' => ['required', 'string'],
        ]);

        $result = EmailVerificationLink::resolve($data['id'], $data['hash'], $data['expires'], $data['signature']);

        if ($result['status'] === 'expired') {
            return $this->sendError('This link has expired. Please sign in and ask for a new one.', ['status' => 'expired'], 422);
        }

        if (!$result['user']) {
            return $this->sendError('This verification link is invalid.', ['status' => 'invalid'], 422);
        }

        $user = $result['user'];

        if ($user->hasVerifiedEmail()) {
            return $this->sendSuccess(['status' => 'already'], 'Your email is already verified.');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $this->sendSuccess(['status' => 'success'], 'Thank you — your email is verified.');
    }

    /** POST /auth/email/resend-verification — a signed-in guest asks for a fresh link. */
    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->sendSuccess(['status' => 'already'], 'Your email is already verified.');
        }

        $user->sendEmailVerificationNotification();

        return $this->sendSuccess(['status' => 'sent'], 'We have sent you a new verification link. Please check your inbox.');
    }
}
