<?php

namespace App\Livewire\Concerns;

use App\Models\MemberProfile;
use App\Models\Sector;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * For forms with the three sector dropdowns: when a member picks "Other Professional Areas",
 * ask which field they mean (e.g. Project Management). The answer is stored as that sector's
 * specialisation on member_sector, so admins see and search it next to the sector.
 */
trait AsksForOtherSectorField
{
    public string $other_sector_field = '';

    #[Computed]
    public function otherSectorId(): ?int
    {
        return Sector::otherId();
    }

    public function picksOtherSector(): bool
    {
        $other = $this->otherSectorId();

        return $other !== null && in_array((string) $other, [
            (string) $this->primary_sector_id,
            (string) $this->second_sector_id,
            (string) $this->third_sector_id,
        ], true);
    }

    protected function loadOtherSectorField(MemberProfile $profile): void
    {
        $this->other_sector_field = (string) $profile->sectors
            ->firstWhere('slug', Sector::OTHER_SLUG)?->pivot->specialisation;
    }

    /**
     * @return array<string, mixed>
     */
    protected function otherSectorFieldRules(bool $required = true): array
    {
        return [
            'other_sector_field' => [
                Rule::requiredIf(fn () => $required && $this->picksOtherSector()),
                'nullable', 'string', 'max:150',
            ],
        ];
    }

    /**
     * Call after syncSectors(): writes the field against the "Other" sector, if it was picked.
     */
    protected function saveOtherSectorField(MemberProfile $profile): void
    {
        $other = $this->otherSectorId();

        if ($other !== null && $this->picksOtherSector()) {
            $profile->sectors()->updateExistingPivot($other, [
                'specialisation' => trim($this->other_sector_field) ?: null,
            ]);
        }
    }
}
