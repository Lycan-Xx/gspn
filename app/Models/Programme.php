<?php

namespace App\Models;

use App\Enums\ProgrammeType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

/**
 * A scholarship or event admins create (e.g. the PTDF scholarship). Active programmes have a public
 * page with a shareable link; members record the ones they took part in on their Expertise page.
 */
#[Fillable(['type', 'name', 'slug', 'sponsor', 'summary', 'sort', 'is_active', 'is_featured'])]
class Programme extends Model
{
    /** Cache keys of public pages that list programmes. */
    public const CACHE_KEYS = ['gspn.public-programmes', 'gspn.sitemap'];

    protected static function booted(): void
    {
        $forget = fn () => array_map(fn ($key) => Cache::forget($key), self::CACHE_KEYS);

        static::saved($forget);
        static::deleted($forget);
    }

    protected function casts(): array
    {
        return [
            'type' => ProgrammeType::class,
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function memberProfiles(): BelongsToMany
    {
        return $this->belongsToMany(MemberProfile::class, 'member_programme')
            ->withPivot(['start_year', 'end_year', 'institution', 'course'])
            ->withTimestamps();
    }

    /**
     * @param  Builder<Programme>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('name');
    }

    /**
     * The call to action on its page and the home page, e.g. "PTDF Scholarship alumni: update your details here".
     */
    protected function heading(): Attribute
    {
        return Attribute::get(fn () => $this->type === ProgrammeType::Event
            ? "Took part in {$this->name}? Add it to your profile."
            : "{$this->name} alumni: update your details here.");
    }

    public function publicUrl(): string
    {
        return route('programmes.show', $this);
    }

    /**
     * "PTDF Scholarship (2006–2007, University of Aberdeen, Petroleum Engineering)". Needs the member_programme pivot.
     */
    public function labelWithDetails(): string
    {
        $details = array_filter([
            self::yearsLabel($this->pivot?->start_year, $this->pivot?->end_year),
            $this->pivot?->institution,
            $this->pivot?->course,
        ]);

        return $details === [] ? $this->name : $this->name.' ('.implode(', ', $details).')';
    }

    /**
     * "2006–2007", "2006" or null, from a member_programme pivot.
     */
    public static function yearsLabel(?int $start, ?int $end): ?string
    {
        if (! $start && ! $end) {
            return null;
        }

        return $start && $end && $start !== $end ? $start.'–'.$end : (string) ($start ?: $end);
    }
}
