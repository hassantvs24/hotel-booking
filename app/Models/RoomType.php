<?php

namespace App\Models;

use App\Models\Concerns\OwnedByVendor;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class RoomType extends Model
{
    use OwnedByVendor;

    protected $with = ['icon'];
    protected $appends = ['icon_url'];

    /*----------------------------------------
     * Relationships
     ----------------------------------------*/
    public function rooms() : HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function icon() : MorphOne
    {
        return $this->morphOne(Media::class, 'media');
    }

    /*----------------------------------------
     * Accessors
     ----------------------------------------*/
    public function getIconUrlAttribute() : string
    {
        $iconUrl = asset('assets/default/default_icon.svg');

        if ($this->icon()->exists()) {
            $iconUrl = $this->relations['icon']->url;
        }

        return $iconUrl;
    }
}
