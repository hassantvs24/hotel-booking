<?php

namespace App\Services\Notify;

use App\Mail\PropertyNameDecisionMail;
use App\Models\PropertyNameRequest;
use App\Support\Mail\DeferMail;
use Illuminate\Support\Facades\Log;

/**
 * The email an owner gets when the admin approves or turns down a property name change they asked for.
 * The bell alert is sent by PropertyNameService::tell(); this adds the email alongside it and never
 * breaks the decision that triggered it (own try/catch).
 */
class PropertyNameMailer
{
    public static function decision(PropertyNameRequest $request, bool $approved): void
    {
        try {
            $owner = $request->user()->first();

            if (!$owner || !filled($owner->email)) {
                return;
            }

            DeferMail::send($owner->email, $owner->name, new PropertyNameDecisionMail([
                'approved' => $approved,
                'guest'    => $owner->name ?: 'there',
                'old_name' => $request->old_name,
                'new_name' => $request->new_name,
                'reason'   => $approved ? null : $request->reason,
                'cta_url'  => rtrim((string) config('app.frontend_url'), '/') . '/profile/request-property',
            ]));
        } catch (\Throwable $e) {
            Log::warning('Property name-decision email was not sent for request ' . $request->id . ': ' . $e->getMessage());
        }
    }
}
