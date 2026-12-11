<?php

namespace App\Http\Controllers\API\Portal\Vendor;

use App\Http\Controllers\BaseController;
use App\Models\City;
use App\Models\Country;
use App\Models\FacilitySub;
use App\Models\Place;
use App\Models\PropertyCategory;
use App\Models\PropertyRequest;
use App\Models\PropertyRule;
use App\Models\State;
use App\Models\User;
use App\Services\Location\AreaPlace;
use App\Notifications\Admin\AdminNotification;
use App\Traits\MediaMan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PropertyDraftController extends BaseController
{
    use MediaMan;

    /*
     * All options needed for the property draft management will be handled here.
     */

    public function options() : JsonResponse
    {
        $propertyTypes = PropertyCategory::select('id', 'name')->get();
        // The countries come from the world list; the divisions, districts and upazilas of a country are asked for one
        // step at a time (GET /portal/location/children) as the owner picks, so the form does not load the whole world.
        $countries = Country::select('id', 'name')->orderBy('name')->get();

        // a hotel lists the things of the whole hotel (Wi-Fi, pool, parking...); the things of a room are picked on the room itself
        $facilities = FacilitySub::with('facility:id,name')
        ->whereHas('facility', fn ($q) => $q->where('facility_for', 'Property'))
        ->select('id', 'name', 'facility_id')
        ->get();
        $rules = PropertyRule::select('id', 'rule_title', 'rule_note')->get();

        return $this->sendSuccess([
            'property_types' => $propertyTypes,
            'countries' => $countries,
            'facilities' => $facilities,
            'rules' => $rules
        ]);

    }

    /*
     * Load the owner's existing draft or create a new empty one
     */

    public function show(Request $request) : JsonResponse
    {
        $user = $request->user();

        $draft = PropertyRequest::query()
            ->where('user_id', $user->id)
            ->where('is_draft', true)
            ->latest()
            ->first();

        if (!$draft) {
            $draft = PropertyRequest::create([
                'user_id'               => $user->id,
                'name'                  => $user->name,
                'owner_email'           => $user->email,
                'contact_number'        => $user->phone ?? '',
                'reason'                => '',
                'property_title'        => '',
                'address'               => '',
                'status'                => 'pending',
                'is_draft'              => true,
                'draft_step'            => 1,
                'draft_data'            => [],
            ]);
        }

        return $this->sendSuccess([
            'draft' => $draft
        ]);
    }

    /*
     *  Used when owner clicks "Continue" from their property list.
     */

    public function showByRef(Request $request): JsonResponse
    {
        $draft = PropertyRequest::query()->where('user_id', $request->user()->id)
            ->where('unique_request_number', $request->input('ref'))
            ->firstOrFail();

        return $this->sendSuccess(['draft' => $draft]);
    }

    /*
     * Save one wizard step when owner clicks continue
     */

    public function saveStep(Request $request, $id, $step) : JsonResponse
    {
        $draft = $this->getDraft($request, $id);

        // What the form already checks is checked again here: a call that skips the form must not store a bad contact or distance
        match ((int) $step) {
            2 => $request->validate([
                'data.name'        => ['nullable', 'string', 'max:255'],
                'data.star_rating' => ['nullable', 'integer', 'between:0,5'],
                'data.email'       => ['nullable', 'email', 'max:255'],
                'data.phone'       => ['nullable', 'string', 'regex:/^\+?[0-9][0-9\s()-]{6,18}$/'],
            ], [
                'data.email.email'  => 'Enter a valid email address, like info@yourproperty.com.',
                'data.phone.regex'  => 'Enter a valid phone number, for example +880 1234 567890.',
            ]),
            6 => $request->validate([
                'data.distance_to_centre' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            ], [
                'data.distance_to_centre.min'     => 'Enter the distance in kilometres, 0 or more.',
                'data.distance_to_centre.max'     => 'Enter the distance in kilometres, 1000 or less.',
                'data.distance_to_centre.numeric' => 'Enter the distance in kilometres as a number, like 2.5.',
            ]),
            default => null,
        };

        $stepData = $request->input('data', []);

        // An upazila / area picked from the world list becomes the property's place
        if ((int) $step === 3) {
            $stepData = $this->placeFromArea($stepData);
        }

        $draftData = $draft->draft_data ?? [];

        // Merge this step's data into the draft JSON
        $draftData['step_' . $step] = $stepData;
        $updates = [
            'draft_data' => $draftData,
            'draft_step' => max((int) $draft->draft_step, (int) $step),
        ];

        // Sync top level columns from step data
        match ((int) $step) {
            1 => $this->syncStep1($updates, $stepData),
            2 => $this->syncStep2($updates, $stepData),
            3 => $this->syncStep3($updates, $stepData),
            default => null,
        };

        $draft->update($updates);

        return $this->sendSuccess([
            'message'    => 'Step ' . $step . ' saved.',
            'draft'      => $draft->fresh(),
        ]);
    }

    /*
     * Upload a single photo for the Photos step (step 5).
     * Stores the file to disk immediately and appends it to draft_data
     * so it survives a refresh — unlike the other steps, photos can't
     * wait for the "Continue" click since the file itself lives in the
     * browser's memory until uploaded.
     */

    public function uploadPhoto(Request $request, $id) : JsonResponse
    {
        $request->validate([
            'photo' => 'required|image|max:5120',
        ]);

        $draft = $this->getDraft($request, $id);

        $stored = $this->storeFile($request->file('photo'), 'properties');

        $draftData = $draft->draft_data ?? [];
        $photos = $draftData['step_5']['photos'] ?? [];
        $photos[] = [
            'name'          => $stored['name'],
            'path'          => $stored['path'],
            'disk'          => $stored['disk'],
            'mime'          => $stored['mime'],
            'size'          => $stored['size'],
            'original_name' => $stored['original_name'],
            'url'           => asset('storage/' . $stored['path'] . '/' . $stored['name']),
        ];
        $draftData['step_5']['photos'] = $photos;

        $draft->update([
            'draft_data' => $draftData,
            'draft_step' => max((int) $draft->draft_step, 5),
        ]);

        return $this->sendSuccess(['photos' => $photos]);
    }

    /*
     * Final Submission, Validates required data, marks as submitted
     */

    public function submit(Request $request, $id) : JsonResponse
    {
        $draft = $this->getDraft($request, $id);

        // Minimum validation before submitting
        if (empty($draft->property_title)) {
            return $this->sendError('Property name is required.', [], 422);
        }

        if (empty($draft->address)) {
            return $this->sendError('Property address is required.', [], 422);
        }

        // The owner has to agree to the privacy policy and the host terms (what they agreed to is recorded below)
        if (!$request->boolean('accept_terms')) {
            return $this->sendError('Please agree to the Privacy Policy and the Host Terms & Conditions to submit.', ['step' => 9], 422);
        }

        // The photos step asks for at least one photo: a listing without any cannot go to review
        if (empty($draft->draft_data['step_5']['photos'] ?? [])) {
            return $this->sendError('Please add at least one photo of your property before you submit.', ['step' => 5], 422);
        }

        // Owner verification (NID + trade licence) is part of every application
        $verification = app(\App\Services\Verification\VerificationService::class);

        if (!$verification->isComplete($request->user(), $draft)) {
            return $this->sendError("Please complete the Verification step: the owner's NID and the trade licence.", ['step' => 8], 422);
        }

        // a document the team refused has to be replaced first, otherwise it would just be refused again
        if ($refused = $verification->rejectedDocuments($draft)) {
            $names = collect($refused)->pluck('label')->map(fn ($l) => $l === 'NID' ? 'NID' : 'trade licence')->implode(' and ');

            return $this->sendError("Please replace your {$names} (our team refused it) in the Verification step before you submit again.", ['step' => 8], 422);
        }

        if ($draft->license?->expires_on?->isPast()) {
            return $this->sendError('The trade licence has expired. Please upload a valid one in the Verification step.', ['step' => 8], 422);
        }

        DB::transaction(function () use ($draft, $request) {
            $draft->update([
                'is_draft'      => false,
                'status'        => 'pending',
                'admin_message' => null,   // the reply to the last round; this is a fresh submission
                'approved_at'   => null,
            ]);

            // who agreed to which version of the host documents, and when
            \App\Models\LegalConsent::recordHostAgreement($request->user(), $draft, $request);
        });

        // Notify all admins — the bell (real-time / saved)...
        User::admins()->each(fn($admin) =>
            $admin->notify(new AdminNotification(
                type:    'property',
                title:   'New property submitted',
                message: ($draft->property_title ?? 'A property') . ' submitted by ' . $request->user()->name . ' — needs review',
                icon:    'bx-building',
                color:   'amber',
                extra:   ['property_request_id' => $draft->id],
                channel: 'admin',
            ))
        );

        // ...and an email, deferred past the response (DeferMail) so a slow/dead mail server never holds up
        // or breaks the submission. Best-effort: a mail failure is swallowed, the application is submitted regardless.
        \App\Services\Notify\PropertyRequestMailer::toAdmins($draft, $request->user());

        return $this->sendSuccess([
            'message'               => 'Your property has been submitted for review. We will notify you once it is approved.',
            'unique_request_number' => $draft->unique_request_number,
        ]);
    }

    /*
     * Discard the draft entirely.
     */

    public function destroy(Request $request, $id): JsonResponse
    {
        $draft = $this->getDraft($request, $id);
        // the draft, its uploaded photos and its licence go together; the owner's NID stays on their account
        app(\App\Services\Property\DraftCleaner::class)->purge($draft);

        return $this->sendSuccess(null, 'Draft discarded.');
    }

    // Helper Functions
    // A draft, or an application the admin sent back ("Edit & resubmit"); one that is waiting for review or approved stays as it is
    private function getDraft(Request $request, $id): PropertyRequest
    {
        return PropertyRequest::query()
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->where(fn ($q) => $q->where('is_draft', true)->orWhere('status', PropertyRequest::STATUS_REJECTED))
            ->firstOrFail();
    }

    private function syncStep1(array &$updates, array $data) : void
    {
        if (!empty($data['property_type_name'])) {
            $updates['reason'] = $data['property_type_name'];
        }
    }

    private function syncStep2(array &$updates, array $data): void
    {
        if (!empty($data['name']))         $updates['property_title']  = $data['name'];
        if (!empty($data['description'])) $updates['description']     = $data['description'];
        if (!empty($data['email']))        $updates['owner_email']     = $data['email'];
        if (!empty($data['phone']))        $updates['contact_number']  = $data['phone'];
    }

    private function placeFromArea(array $data): array
    {
        if (empty($data['area_id'])) {
            return $data;
        }

        $place = app(AreaPlace::class)->forArea(
            (int) $data['area_id'],
            $data['city_id'] ?? 0,
            isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null,
            isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null,
        );

        $data['place_id'] = $place->id;

        return $data;
    }

    private function syncStep3(array &$updates, array $data): void
    {
        if (!empty($data['address']))   $updates['address']   = $data['address'];
        if (!empty($data['city']))      $updates['city']      = $data['city'];
        if (!empty($data['state']))     $updates['state']     = $data['state'];
        if (isset($data['latitude']))   $updates['latitude']  = $data['latitude'];
        if (isset($data['longitude']))  $updates['longitude'] = $data['longitude'];
    }
}
