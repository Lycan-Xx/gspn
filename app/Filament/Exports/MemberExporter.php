<?php

namespace App\Filament\Exports;

use App\Models\MemberProfile;
use App\Support\Countries;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/**
 * Excel/CSV export of members (spec §7.4). Free-text columns are sanitised against
 * spreadsheet formula injection because members type them.
 */
class MemberExporter extends Exporter
{
    protected static ?string $model = MemberProfile::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('user.name')->label('Name')->preventFormulaInjection(),
            ExportColumn::make('user.email')->label('Email')->preventFormulaInjection(),
            ExportColumn::make('phone')->label('Phone')->preventFormulaInjection(),
            ExportColumn::make('preferred_contact')->label('Preferred contact')
                ->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('lga.name')->label('LGA of origin'),
            ExportColumn::make('hometown')->label('Hometown')->preventFormulaInjection(),
            ExportColumn::make('country_code')->label('Country of residence')
                ->formatStateUsing(fn ($state) => Countries::name($state)),
            ExportColumn::make('city')->label('City')->preventFormulaInjection(),
            ExportColumn::make('is_returnee')->label('Returnee')
                ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
            ExportColumn::make('primary_sector')->label('Main sector')
                ->state(fn (MemberProfile $record) => $record->primarySector()?->name),
            ExportColumn::make('sectors_list')->label('All sectors')
                ->state(fn (MemberProfile $record) => $record->sectors->pluck('name')->implode('; ')),
            ExportColumn::make('specialisations')->label('Specialisations')->preventFormulaInjection()
                ->state(fn (MemberProfile $record) => $record->sectors->pluck('pivot.specialisation')->filter()->implode('; ')),
            ExportColumn::make('programmes_list')->label('Scholarships and programmes')->preventFormulaInjection()
                ->state(fn (MemberProfile $record) => $record->programmes->map->labelWithDetails()->implode('; ')),
            ExportColumn::make('highest_qualification')->label('Highest qualification')
                ->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('experience_band')->label('Experience')
                ->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('job_title')->label('Job title')->preventFormulaInjection(),
            ExportColumn::make('employer')->label('Employer')->preventFormulaInjection(),
            ExportColumn::make('skills_list')->label('Skills')->preventFormulaInjection()
                ->state(fn (MemberProfile $record) => implode('; ', (array) ($record->skills ?? []))),
            ExportColumn::make('qualifications_list')->label('Qualifications')->preventFormulaInjection()->enabledByDefault(false)
                ->state(fn (MemberProfile $record) => $record->qualifications
                    ->map(fn ($q) => trim($q->title.($q->institution ? ', '.$q->institution : '').($q->year ? ' ('.$q->year.')' : '')))
                    ->implode('; ')),
            ExportColumn::make('contributions_list')->label('Ways to contribute')
                ->state(fn (MemberProfile $record) => $record->contributionTypes->pluck('name')->implode('; ')),
            ExportColumn::make('availability_list')->label('Availability')
                ->state(fn (MemberProfile $record) => collect(MemberProfile::AVAILABILITY_FLAGS)
                    ->filter(fn ($label, $flag) => $record->isAvailableFor($flag))
                    ->implode('; ')),
            ExportColumn::make('linkedin_url')->label('LinkedIn')->preventFormulaInjection()->enabledByDefault(false),
            ExportColumn::make('verification_status')->label('Verification')
                ->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('completeness')->label('Profile complete (%)'),
            ExportColumn::make('contactable_by_gspn')->label('May be contacted')
                ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
            ExportColumn::make('created_at')->label('Registered')
                ->formatStateUsing(fn ($state) => $state?->format('Y-m-d')),
        ];
    }

    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with(['user', 'lga', 'sectors', 'qualifications', 'contributionTypes', 'programmes']);
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your member export is ready: '.Number::format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed.';
        }

        return $body;
    }
}
