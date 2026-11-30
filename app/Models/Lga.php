<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Local Government Area of Adamawa State.
 */
#[Fillable(['name', 'slug'])]
class Lga extends Model
{
    public function memberProfiles(): HasMany
    {
        return $this->hasMany(MemberProfile::class);
    }
}
