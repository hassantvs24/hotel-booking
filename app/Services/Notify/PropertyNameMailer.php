<?php

namespace App\Services\Notify;

use App\Mail\NewNameChangeRequestMail;
use App\Mail\PropertyNameDecisionMail;
use App\Models\PropertyNameRequest;
use App\Models\User;
use App\Support\Mail\DeferMail;
use Illuminate\Support\Facades\Log;

/**
 * The emails around a property name change: the owner's decision email (approved / turned down), and the
 * admins' "a name change is waiting" email when an owner first asks. Both ride alongside the existing bells
 * and never break the action that triggered them (own try/catch); delivery is deferred past the response.
 */
class PropertyNameMailer
{
    /** Tell every admin an owner has asked to rename a property (beside the bell in PropertyNameService::submit). */
    public static function toAdmins(PropertyNameRequest $request, User $owner): void
    {
        try {
            $data = [
                'owner'       => $owner->name ?: 'An owner',
                'owner_email' => $owner->email,
                'old_name'    => $request->old_name,
                'new_name'    => $request->new_name,
                'cta_url'     => rtrim((string) config('app.admin_url'), '/') . '/property-changes/names',
            ];

            User::admins()
                ->get(['id', 'name', 'email'])
                ->each(function (User $admin) use ($data) {
                    if (!filled($admin->email)) {
                        return;
                    }
                    DeferMail::send($admin->email, $admin->name, new NewNameChangeRequestMail($data));
                });
        } catch (\Throwable $e) {
            Log::warning('New name-change-request admin email was not sent for request ' . ($request->id ?? '?') . ': ' . $e->getMessage());
        }
    }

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
