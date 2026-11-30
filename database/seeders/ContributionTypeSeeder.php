<?php

namespace Database\Seeders;

use App\Models\ContributionType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ContributionTypeSeeder extends Seeder
{
    /** Ways a member can contribute to Adamawa's development (SRS §4.3 E). */
    public const TYPES = [
        'Technical and professional consultancy',
        'Policy and strategic advisory support',
        'Research and innovation',
        'Training and capacity development',
        'Mentorship and coaching',
        'Academic collaboration',
        'Project design and implementation support',
        'Business partnerships',
        'Investment and entrepreneurship',
        'Institutional development',
        'Volunteering and community development',
        'Other professional contributions',
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::TYPES as $name) {
            ContributionType::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sort' => $sort += 10, 'is_active' => true],
            );
        }
    }
}
