<?php

namespace App\Services\Property;

use App\Models\Facility;
use App\Models\FacilityRequest;
use App\Models\FacilitySub;
use App\Models\Property;
use App\Models\User;
use App\Notifications\Admin\AdminNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The admin keeps the list of facilities. An owner who misses one asks for it here; the admin adds it to the list (and, for a hotel
 * facility, it is ticked for the owner's hotel) or turns the request down with a reason the owner reads. Same way as a new property name.
 */
class FacilityRequestService
{
    /** An owner may have this many requests waiting at the same time */
    public const MAX_PENDING = 5;

    /** Spaces squeezed, so "  free   wifi " becomes "free wifi" */
    public static function clean(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    /** Why a facility name is not acceptable, or null */
    public static function problem(string $name): ?string
    {
        $n = self::clean($name);

        if (mb_strlen($n) < 2) {
            return 'Write the name of the facility (at least 2 letters).';
        }

        if (mb_strlen($n) > 80) {
            return 'The name is too long (80 letters at most).';
        }

        if (preg_match('/[<>]|https?:|www\./i', $n)) {
            return 'Write only the name of the facility.';
        }

        if (!preg_match('/\p{L}/u', $n)) {
            return 'The name needs letters.';
        }

        return null;
    }

    /** The facility with this name, if the list already has it (any group, any case) */
    public function existing(string $name): ?FacilitySub
    {
        $n = mb_strtolower(self::clean($name));

        return FacilitySub::with('facility:id,name,facility_for')
            ->whereRaw('LOWER(name) = ?', [$n])
            ->first();
    }

    /**
     * An owner asks for a facility.
     *
     * @param array{name: string, facility_for?: string, group_hint?: ?string, why?: ?string, property_id?: ?int} $data
     */
    public function submit(User $by, array $data): FacilityRequest
    {
        if ($by->is_admin) {
            throw ValidationException::withMessages(['name' => ['You keep the list: add the facility under Facilities.']]);
        }

        $name = self::clean($data['name'] ?? '');

        if ($why = self::problem($name)) {
            throw ValidationException::withMessages(['name' => [$why]]);
        }

        $for = ($data['facility_for'] ?? 'Property') === 'Room' ? 'Room' : 'Property';

        // the list may already have it: then there is nothing to ask for
        if ($found = $this->existing($name)) {
            $where = $found->facility?->name ? ' (under "' . $found->facility->name . '")' : '';

            throw ValidationException::withMessages(['name' => ['"' . $found->name . '" is already in the list' . $where . '. Pick it from there.']]);
        }

        // the hotel it is asked for: one of the owner's own
        $propertyId = null;
        if (!empty($data['property_id'])) {
            $propertyId = Property::where('id', (int) $data['property_id'])->where('user_id', $by->id)->value('id');
        }
        $propertyId ??= $by->properties()->value('id');

        return DB::transaction(function () use ($by, $name, $for, $data, $propertyId) {
            $mine = FacilityRequest::where('user_id', $by->id)->where('status', 'pending')->lockForUpdate()->get();

            // asking for the same thing twice changes nothing
            if ($same = $mine->first(fn ($r) => mb_strtolower($r->name) === mb_strtolower($name))) {
                return $same;
            }

            if ($mine->count() >= self::MAX_PENDING) {
                throw ValidationException::withMessages(['name' => ['You already have ' . self::MAX_PENDING . ' requests waiting. Wait for an answer, or take one back.']]);
            }

            $request = FacilityRequest::create([
                'user_id'      => $by->id,
                'property_id'  => $propertyId,
                'status'       => 'pending',
                'name'         => $name,
                'facility_for' => $for,
                'group_hint'   => ($hint = self::clean((string) ($data['group_hint'] ?? ''))) !== '' ? mb_substr($hint, 0, 80) : null,
                'why'          => ($why = trim((string) ($data['why'] ?? ''))) !== '' ? mb_substr($why, 0, 500) : null,
            ]);

            $hotel = $propertyId ? Property::whereKey($propertyId)->value('name') : null;

            User::admins()->each(fn ($admin) => $admin->notify(new AdminNotification(
                type: 'property',
                title: 'New facility asked for',
                message: '"' . $name . '" (' . ($for === 'Room' ? 'for a room' : 'for the whole hotel') . ')' . ($hotel ? ' from ' . $hotel : ''),
                icon: 'bx-wrench',
                color: 'amber',
                extra: ['facility_request_id' => $request->id, 'property_id' => $propertyId, 'always' => true],
                channel: 'admin',
            )));

            return $request;
        });
    }

    /**
     * The admin adds it to the list, in a group of the same kind (hotel or room). A hotel facility is also ticked for the hotel that asked.
     */
    public function approve(FacilityRequest $request, User $admin, int $groupId, ?string $name = null): FacilityRequest
    {
        $final = self::clean($name ?? $request->name);

        if ($why = self::problem($final)) {
            throw ValidationException::withMessages(['name' => [$why]]);
        }

        $group = Facility::find($groupId);

        if (!$group) {
            throw ValidationException::withMessages(['facility_id' => ['Choose the group it belongs to.']]);
        }

        if ($group->facility_for !== $request->facility_for) {
            $kind = $request->facility_for === 'Room' ? 'a room' : 'the whole hotel';

            throw ValidationException::withMessages(['facility_id' => ['This facility is for ' . $kind . ': choose a group of that kind.']]);
        }

        return DB::transaction(function () use ($request, $admin, $group, $final) {
            $request = FacilityRequest::lockForUpdate()->findOrFail($request->id);

            $this->mustBePending($request);

            // already in the list (asked by someone else before, or added meanwhile): use that one, do not add it twice
            $sub = $this->existing($final);
            $added = false;

            if (!$sub) {
                $sub = FacilitySub::create(['name' => $final, 'facility_id' => $group->id]);
                $added = true;
            }

            $ticked = false;
            if ($request->facility_for === 'Property' && $request->property_id && ($property = Property::find($request->property_id))) {
                $property->facilities()->syncWithoutDetaching([$sub->id]);
                $ticked = true;
            }

            $request->update([
                'status' => 'approved', 'facility_id' => $sub->facility_id, 'sub_facility_id' => $sub->id,
                'decided_by' => $admin->id, 'decided_at' => now(),
            ]);

            $this->tell(
                $request,
                'Your facility was added',
                '"' . $sub->name . '" is now in the list' . ($ticked ? ' and ticked for your hotel' : ($request->facility_for === 'Room' ? '. Tick it on your rooms' : '. You can tick it now')) . '.',
                'green',
            );

            return $request;
        });
    }

    public function reject(FacilityRequest $request, User $admin, string $reason): FacilityRequest
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => ['Write why it is not added: the owner will read it.']]);
        }

        return DB::transaction(function () use ($request, $admin, $reason) {
            $request = FacilityRequest::lockForUpdate()->findOrFail($request->id);

            $this->mustBePending($request);

            $request->update(['status' => 'rejected', 'reason' => mb_substr($reason, 0, 500), 'decided_by' => $admin->id, 'decided_at' => now()]);

            $this->tell($request, 'Your facility was not added', '"' . $request->name . '": ' . $request->reason, 'red');

            return $request;
        });
    }

    /** The owner takes the request back */
    public function cancel(FacilityRequest $request, User $by): FacilityRequest
    {
        return DB::transaction(function () use ($request, $by) {
            $request = FacilityRequest::lockForUpdate()->findOrFail($request->id);

            if ((int) $request->user_id !== (int) $by->id && !$by->is_admin) {
                abort(404);
            }

            $this->mustBePending($request);

            $request->update(['status' => 'cancelled', 'decided_at' => now()]);

            return $request;
        });
    }

    private function mustBePending(FacilityRequest $request): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['request' => ['This request has already been dealt with.']]);
        }
    }

    private function tell(FacilityRequest $request, string $title, string $message, string $color): void
    {
        $request->user?->notify(new AdminNotification(
            type: 'property', title: $title, message: $message, icon: 'bx-wrench', color: $color,
            extra: ['facility_request_id' => $request->id, 'property_id' => $request->property_id, 'always' => true], channel: 'admin',
        ));
    }
}
