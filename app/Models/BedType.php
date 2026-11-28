<?php

namespace App\Models;

use App\Models\Concerns\OwnedByVendor;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BedType extends Model
{
    use OwnedByVendor;

    /*----------------------------------------
     * Relationships
     ----------------------------------------*/
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
