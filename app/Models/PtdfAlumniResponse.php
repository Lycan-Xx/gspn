<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One answer to the "Adamawa PTDF Scholars Alumni" form, the client's Google Form rebuilt on
 * the site (11 Dec 2026). Standalone: it has nothing to do with member accounts.
 */
#[Fillable([
    'full_name', 'local_government', 'scholarship_year', 'scholarship_start_year', 'university',
    'course_of_study', 'area_of_specialization', 'professional_bio', 'tag_support_areas', 'phone',
    'email', 'city_country', 'organisation', 'position', 'ip',
])]
class PtdfAlumniResponse extends Model
{
    /** The form's title and description, word for word from the client's Google Form. */
    public const TITLE = 'Adamawa PTDF Scholars Alumni';

    public const DESCRIPTION = 'The purpose of this form is to collect information on All Ex-PTDF Scholars from Adamawa State';

    /**
     * The questions, in the Google Form's order and wording. Field => label.
     *
     * @var array<string, string>
     */
    public const QUESTIONS = [
        'full_name' => 'Full Name',
        'local_government' => 'Local Government',
        'scholarship_year' => 'Scholarship Year e.g 2006 to 2007',
        'university' => 'University',
        'course_of_study' => 'Course of Study',
        'area_of_specialization' => 'Area of Specialization',
        'professional_bio' => 'Short Professional Bio',
        'tag_support_areas' => 'Areas I can support TAG Movement',
        'phone' => 'Phone number',
        'email' => 'Email',
        'city_country' => 'City and Country of Residence',
        'organisation' => 'Current Organisation /Place of Work',
        'position' => 'Position/Rank',
    ];

    /** Required, as on the Google Form. */
    public const REQUIRED = ['full_name', 'phone', 'email'];

    protected static function booted(): void
    {
        static::saving(function (PtdfAlumniResponse $response) {
            $response->scholarship_start_year = self::firstYear($response->scholarship_year);
        });
    }

    protected function casts(): array
    {
        return ['scholarship_start_year' => 'integer'];
    }

    /**
     * The first plausible year in free text such as "2006 to 2007" or "2006/07".
     */
    public static function firstYear(?string $text): ?int
    {
        if (blank($text) || ! preg_match('/\b(19[5-9]\d|20\d\d)\b/', $text, $match)) {
            return null;
        }

        return (int) $match[1];
    }
}
