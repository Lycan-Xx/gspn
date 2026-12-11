<?php

namespace App\Filament\Exports;

use App\Models\PtdfAlumniResponse;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/**
 * Excel/CSV export of PTDF alumni responses, with the form's own question labels as headings.
 * Every answer is typed by the public, so all columns are sanitised against formula injection.
 */
class PtdfAlumniExporter extends Exporter
{
    protected static ?string $model = PtdfAlumniResponse::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')->label('Timestamp')
                ->formatStateUsing(fn ($state) => $state?->format('Y-m-d H:i')),
            ...collect(PtdfAlumniResponse::QUESTIONS)
                ->map(fn (string $label, string $field) => ExportColumn::make($field)->label($label)->preventFormulaInjection())
                ->values()->all(),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your PTDF alumni export is ready: '.Number::format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed.';
        }

        return $body;
    }
}
