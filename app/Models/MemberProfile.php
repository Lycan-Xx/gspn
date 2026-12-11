<?php

namespace App\Models;

use App\Enums\ContactMethod;
use App\Enums\ExperienceBand;
use App\Enums\Gender;
use App\Enums\Qualification as QualificationLevel;
use App\Enums\VerificationStatus;
use App\Support\Countries;
use App\Support\ProfileCompleteness;
use Database\Factories\MemberProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'phone', 'preferred_contact', 'gender', 'lga_id', 'hometown', 'country_code', 'city',
    'is_returnee', 'highest_qualification', 'experience_band', 'job_title', 'employer', 'bio',
    'career_summary', 'achievements', 'publications', 'linkedin_url', 'website_url', 'photo_path',
    'skills', 'availability', 'contribution_note', 'verification_status', 'verified_at', 'verified_by',
    'verification_note', 'contactable_by_gspn', 'newsletter_opt_in', 'share_with_partners',
    'deletion_requested_at',
])]
class MemberProfile extends Model
{
    /** @use HasFactory<MemberProfileFactory> */
    use HasFactory;

    /** Availability flags stored in the `availability` JSON column. */
    public const AVAILABILITY_FLAGS = [
        'engagements' => 'Available for professional engagements',
        'virtual' => 'Virtual consultations',
        'physical_in_adamawa' => 'Physical engagements in Adamawa',
        'mentoring' => 'Mentoring',
        'project_support' => 'Supporting specific projects',
    ];

    protected $attributes = [
        'verification_status' => 'unverified',
        'preferred_contact' => 'email',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'preferred_contact' => ContactMethod::class,
            'gender' => Gender::class,
            'highest_qualification' => QualificationLevel::class,
            'experience_band' => ExperienceBand::class,
            'verification_status' => VerificationStatus::class,
            'is_returnee' => 'boolean',
            'contactable_by_gspn' => 'boolean',
            'newsletter_opt_in' => 'boolean',
            'share_with_partners' => 'boolean',
            'skills' => 'array',
            'availability' => 'array',
            'verified_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'completeness' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MemberProfile $profile) {
            if ($profile->country_code) {
                $profile->country_code = strtoupper($profile->country_code);
            }
            $profile->completeness = ProfileCompleteness::score($profile);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function sectors(): BelongsToMany
    {
        return $this->belongsToMany(Sector::class, 'member_sector')
            ->withPivot(['is_primary', 'specialisation']);
    }

    public function contributionTypes(): BelongsToMany
    {
        return $this->belongsToMany(ContributionType::class, 'member_contribution');
    }

    /**
     * Scholarships and events the member took part in, with the years and where.
     */
    public function programmes(): BelongsToMany
    {
        return $this->belongsToMany(Programme::class, 'member_programme')
            ->withPivot(['start_year', 'end_year', 'institution', 'course'])
            ->withTimestamps()
            ->orderBy('programmes.sort');
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(Qualification::class)->orderByDesc('year');
    }

    public function adminNotes(): HasMany
    {
        return $this->hasMany(AdminNote::class)->latest();
    }

    public function primarySector(): ?Sector
    {
        return $this->sectors->firstWhere('pivot.is_primary', true) ?? $this->sectors->first();
    }

    public function countryName(): ?string
    {
        return Countries::name($this->country_code);
    }

    public function isAvailableFor(string $flag): bool
    {
        return (bool) ($this->availability[$flag] ?? false);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    /**
     * Recalculate completeness after related records (sectors, qualifications, contributions) change.
     */
    public function refreshCompleteness(): void
    {
        $this->unsetRelations();
        $score = ProfileCompleteness::score($this);

        if ($score !== $this->completeness) {
            $this->forceFill(['completeness' => $score])->saveQuietly();
        }
    }

    /**
     * Set the member's sectors (up to three, the first is their main one), keeping any
     * specialisations already written against sectors that stay.
     *
     * @param  list<int|string|null>  $ids
     */
    public function syncSectors(array $ids): void
    {
        $existing = $this->sectors()->pluck('member_sector.specialisation', 'sectors.id');
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $this->sectors()->sync(collect($ids)->mapWithKeys(fn ($id, $i) => [$id => [
            'is_primary' => $i === 0,
            'specialisation' => $existing[$id] ?? null,
        ]])->all());
    }

    /**
     * @param  Builder<MemberProfile>  $query
     */
    public function scopeVerified(Builder $query): void
    {
        $query->where('verification_status', VerificationStatus::Verified->value);
    }

    /**
     * Members with an active account (and a confirmed email, while verification is switched on).
     *
     * @param  Builder<MemberProfile>  $query
     */
    public function scopeActiveMembers(Builder $query): void
    {
        $query->whereHas('user', fn (Builder $q) => $q
            ->when(config('gspn.require_email_verification'), fn (Builder $q) => $q->whereNotNull('email_verified_at'))
            ->where('status', 'active'));
    }

    /**
     * Members who haven't yet given the basics admins search by (see App\Support\Onboarding).
     *
     * @param  Builder<MemberProfile>  $query
     */
    public function scopeOnboardingIncomplete(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNull('phone')
            ->orWhereNull('hometown')
            ->orWhereNull('city')
            ->orWhereNull('highest_qualification')
            ->orWhereNull('experience_band')
            ->orWhereDoesntHave('sectors'));
    }
}
