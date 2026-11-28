<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An owner's wish for a facility that is not in the list yet. Only the admin can add to the list. */
class FacilityRequest extends Model
{
    protected $guarded = [];

    protected $casts = ['decided_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed();
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function subFacility(): BelongsTo
    {
        return $this->belongsTo(FacilitySub::class, 'sub_facility_id');
    }
}
