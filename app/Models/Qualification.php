<?php

namespace App\Models;

use App\Enums\QualificationType;
use Database\Factories\QualificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A degree, certification or professional membership listed by a member.
 */
#[Fillable(['member_profile_id', 'type', 'title', 'institution', 'year'])]
class Qualification extends Model
{
    /** @use HasFactory<QualificationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => QualificationType::class,
            'year' => 'integer',
        ];
    }

    public function memberProfile(): BelongsTo
    {
        return $this->belongsTo(MemberProfile::class);
    }
}
