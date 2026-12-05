<?php

namespace Database\Factories;

use App\Enums\ContactMethod;
use App\Enums\EngagementTerm;
use App\Enums\ExperienceBand;
use App\Enums\Gender;
use App\Enums\Qualification;
use App\Enums\VerificationStatus;
use App\Models\Lga;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\Countries;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberProfile>
 */
class MemberProfileFactory extends Factory
{
    /** Weighted toward where Adamawa's diaspora actually lives. */
    private const COUNTRIES = [
        'NG' => 30, 'GB' => 18, 'US' => 14, 'CA' => 8, 'SA' => 6, 'AE' => 5, 'DE' => 4,
        'IE' => 3, 'QA' => 3, 'MY' => 3, 'GH' => 2, 'ZA' => 2, 'FR' => 1, 'IN' => 1,
    ];

    private const CITIES = [
        'NG' => ['Abuja', 'Lagos', 'Kano', 'Kaduna', 'Port Harcourt', 'Jos'],
        'GB' => ['London', 'Manchester', 'Birmingham', 'Leeds', 'Aberdeen'],
        'US' => ['Houston', 'Atlanta', 'New York', 'Dallas', 'Washington, DC'],
        'CA' => ['Toronto', 'Calgary', 'Ottawa', 'Winnipeg'],
        'SA' => ['Riyadh', 'Jeddah', 'Dammam'],
        'AE' => ['Dubai', 'Abu Dhabi'],
        'DE' => ['Berlin', 'Munich', 'Hamburg'],
        'IE' => ['Dublin', 'Cork'],
        'QA' => ['Doha'],
        'MY' => ['Kuala Lumpur'],
        'GH' => ['Accra'],
        'ZA' => ['Johannesburg', 'Cape Town'],
        'FR' => ['Paris'],
        'IN' => ['Bengaluru'],
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $country = $this->weightedCountry();
        $dial = Countries::dial($country) ?? 234;

        return [
            'user_id' => User::factory(),
            'phone' => '+'.$dial.fake()->numerify('#########'),
            'preferred_contact' => fake()->randomElement(ContactMethod::cases()),
            'gender' => fake()->optional(0.8)->randomElement(Gender::cases()),
            'lga_id' => fn () => Lga::query()->inRandomOrder()->value('id')
                ?? Lga::create(['name' => 'Yola North', 'slug' => 'yola-north'])->id,
            'hometown' => fake()->randomElement(['Jimeta', 'Yola', 'Mubi', 'Numan', 'Ganye', 'Michika', 'Gombi', 'Hong', 'Song', 'Fufore']),
            'country_code' => $country,
            'city' => fake()->randomElement(self::CITIES[$country] ?? ['Capital']),
            'is_returnee' => $country === 'NG' && fake()->boolean(40),
            'highest_qualification' => fake()->randomElement([
                Qualification::Bachelors, Qualification::Bachelors, Qualification::Masters, Qualification::Masters,
                Qualification::Doctorate, Qualification::Hnd, Qualification::Professional,
            ]),
            'experience_band' => fake()->randomElement(ExperienceBand::cases()),
            'job_title' => fake()->optional(0.85)->jobTitle(),
            'employer' => fake()->optional(0.6)->company(),
            'bio' => fake()->optional(0.6)->paragraph(2),
            'career_summary' => fake()->optional(0.5)->paragraphs(2, true),
            'linkedin_url' => fake()->boolean(40) ? 'https://www.linkedin.com/in/'.fake()->userName() : null,
            'skills' => fake()->boolean(60) ? fake()->words(fake()->numberBetween(2, 8)) : null,
            'availability' => [
                'engagements' => fake()->boolean(70),
                'virtual' => fake()->boolean(80),
                'physical_in_adamawa' => fake()->boolean(40),
                'mentoring' => fake()->boolean(50),
                'project_support' => fake()->boolean(50),
                'term' => fake()->randomElement(EngagementTerm::cases())->value,
            ],
            'verification_status' => fake()->randomElement([
                VerificationStatus::Unverified, VerificationStatus::Unverified,
                VerificationStatus::Pending, VerificationStatus::Verified,
            ]),
            'contactable_by_gspn' => fake()->boolean(75),
            'newsletter_opt_in' => fake()->boolean(70),
            'share_with_partners' => false,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    /**
     * A member straight after registration: account and background only, nothing from onboarding yet.
     */
    public function justRegistered(): static
    {
        return $this->state(fn () => [
            'phone' => null,
            'preferred_contact' => 'email',
            'gender' => null,
            'hometown' => null,
            'city' => null,
            'is_returnee' => false,
            'highest_qualification' => null,
            'experience_band' => null,
            'job_title' => null,
            'employer' => null,
            'bio' => null,
            'career_summary' => null,
            'linkedin_url' => null,
            'skills' => null,
            'availability' => null,
            'verification_status' => VerificationStatus::Unverified,
            'contactable_by_gspn' => false,
            'newsletter_opt_in' => false,
        ]);
    }

    private function weightedCountry(): string
    {
        $roll = fake()->numberBetween(1, array_sum(self::COUNTRIES));
        foreach (self::COUNTRIES as $code => $weight) {
            if (($roll -= $weight) <= 0) {
                return $code;
            }
        }

        return 'NG';
    }
}
