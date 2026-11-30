<?php

namespace Database\Seeders;

use App\Models\Sector;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SectorSeeder extends Seeder
{
    /** The 17 professional sectors from the SRS, with their Lucide icon names. */
    public const SECTORS = [
        'Information Technology and Digital Transformation' => 'laptop',
        'Cybersecurity and Data Protection' => 'shield-check',
        'Engineering and Infrastructure' => 'cog',
        'Medicine and Healthcare' => 'stethoscope',
        'Education and Academic Research' => 'graduation-cap',
        'Agriculture and Agribusiness' => 'sprout',
        'Business, Finance and Investment' => 'chart-line',
        'Law, Governance and Public Administration' => 'scale',
        'Energy, Environment and Natural Resources' => 'leaf',
        'Construction, Architecture and Urban Planning' => 'building-2',
        'Science, Technology and Innovation' => 'flask-conical',
        'Media, Communication and Creative Industries' => 'megaphone',
        'Transportation and Logistics' => 'truck',
        'Entrepreneurship and Business Development' => 'lightbulb',
        'International Relations and Diplomacy' => 'globe',
        'Social Development and Humanitarian Services' => 'hand-heart',
        'Other Professional Areas' => 'circle-ellipsis',
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::SECTORS as $name => $icon) {
            Sector::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'icon' => $icon, 'sort' => $sort += 10, 'is_active' => true],
            );
        }
    }
}
