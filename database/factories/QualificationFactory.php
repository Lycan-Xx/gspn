<?php

namespace Database\Factories;

use App\Enums\QualificationType;
use App\Models\MemberProfile;
use App\Models\Qualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Qualification>
 */
class QualificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(QualificationType::cases());

        return [
            'member_profile_id' => MemberProfile::factory(),
            'type' => $type,
            'title' => match ($type) {
                QualificationType::Degree => fake()->randomElement(['BSc', 'BEng', 'MSc', 'MBA', 'PhD', 'MBBS']).' '.fake()->randomElement(['Computer Science', 'Civil Engineering', 'Economics', 'Public Health', 'Agricultural Economics', 'Law']),
                QualificationType::Certification => fake()->randomElement(['PMP', 'CISSP', 'ACCA', 'CFA Level II', 'AWS Solutions Architect', 'COREN']),
                QualificationType::Membership => fake()->randomElement(['Nigerian Society of Engineers', 'Nigerian Medical Association', 'ICAN', 'British Computer Society', 'IEEE']),
            },
            'institution' => fake()->optional(0.8)->randomElement(['Modibbo Adama University', 'American University of Nigeria', 'University of Maiduguri', 'Ahmadu Bello University', 'University of Leeds', 'University of Toronto', 'Texas A&M University']),
            'year' => fake()->optional(0.9)->numberBetween(1990, 2026),
        ];
    }
}
