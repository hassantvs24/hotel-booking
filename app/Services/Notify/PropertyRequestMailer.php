<?php

namespace App\Services\Notify;

use App\Mail\NewPropertyRequestMail;
use App\Models\User;
use App\Support\Mail\DeferMail;
use Illuminate\Support\Facades\Log;

/**
 * The email every admin gets when an owner submits a property application for review.
 * The bell alert is sent inline by PropertyDraftController::submit; this adds the email beside it.
 * Deferred (DeferMail) so a slow or dead mail server can never delay or break the submission, and it
 * never throws — a mail problem must not surface to the owner.
 */
class PropertyRequestMailer
{
    public static function toAdmins($draft, User $owner): void
    {
        try {
            $data = [
                'title'       => $draft->property_title ?: 'A property',
                'type'        => $draft->property_type ?? null,
                'owner'       => $owner->name ?: 'An owner',
                'owner_email' => $owner->email,
                'address'     => $draft->address ?? null,
                'reference'   => $draft->unique_request_number,
                'cta_url'     => rtrim((string) config('app.admin_url'), '/') . '/properties/request',
            ];

            User::admins()
                ->get(['id', 'name', 'email'])
                ->each(function (User $admin) use ($data) {
                    if (!filled($admin->email)) {
                        return;
                    }
                    DeferMail::send($admin->email, $admin->name, new NewPropertyRequestMail($data));
                });
        } catch (\Throwable $e) {
            Log::warning('New-property-request admin email was not sent for draft ' . ($draft->id ?? '?') . ': ' . $e->getMessage());
        }
    }
}
