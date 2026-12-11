<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'icon', 'sort', 'is_active'])]
class Sector extends Model
{
    /**
     * The catch-all sector. Members who pick it are asked for their field, which is stored as
     * that sector's specialisation.
     */
    public const OTHER_SLUG = 'other-professional-areas';

    public static function otherId(): ?int
    {
        $id = static::query()->where('slug', self::OTHER_SLUG)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function isOther(): bool
    {
        return $this->slug === self::OTHER_SLUG;
    }

    /**
     * The name with the member's own field for the catch-all sector, e.g.
     * "Other Professional Areas: Project Management". Needs the member_sector pivot.
     */
    public function labelWithField(): string
    {
        $field = $this->pivot?->specialisation;

        return $this->isOther() && filled($field) ? $this->name.': '.$field : $this->name;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function memberProfiles(): BelongsToMany
    {
        return $this->belongsToMany(MemberProfile::class, 'member_sector')
            ->withPivot(['is_primary', 'specialisation']);
    }

    /**
     * @param  Builder<Sector>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('name');
    }
}
