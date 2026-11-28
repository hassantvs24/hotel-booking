<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A list the admin keeps for every hotel (owner_user_id empty = shared) that a property owner can add their own entries to.
 * An owner sees the shared entries and their own, and can change only their own; the admin sees and changes all of them.
 * Used by the admin panel's controllers only: guests read these lists without any of this.
 */
trait OwnedByVendor
{
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id')->withTrashed()->select('id', 'name');
    }

    /** What this user may see: everything for the admin, else the shared entries and their own */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->is_admin) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull($this->getTable() . '.owner_user_id');

            if ($user) {
                $q->orWhere($this->getTable() . '.owner_user_id', $user->id);
            }
        });
    }

    /** The admin changes any entry; an owner only their own */
    public function canBeChangedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->is_admin || ($this->owner_user_id !== null && (int) $this->owner_user_id === (int) $user->id);
    }

    /** Tells the panel what this user can do with the row (shared rows are read-only for an owner) */
    public function markFor(?User $user): static
    {
        $this->setAttribute('can_edit', $this->canBeChangedBy($user));
        $this->setAttribute('is_shared', $this->owner_user_id === null);

        return $this;
    }
}
