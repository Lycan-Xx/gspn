<?php

namespace App\Filament\Resources\PtdfAlumni\Pages;

use App\Filament\Exports\PtdfAlumniExporter;
use App\Filament\Resources\PtdfAlumni\PtdfAlumniResource;
use App\Filament\Resources\PtdfAlumni\Widgets\AlumniByLgaChart;
use App\Filament\Resources\PtdfAlumni\Widgets\AlumniByYearChart;
use App\Filament\Resources\PtdfAlumni\Widgets\AlumniStats;
use App\Models\PtdfAlumniResponse;
use App\Support\AdminLog;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPtdfAlumni extends ListRecords
{
    protected static string $resource = PtdfAlumniResource::class;

    public function getSubheading(): ?string
    {
        return PtdfAlumniResponse::DESCRIPTION.'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->label('Export')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->exporter(PtdfAlumniExporter::class)
                ->after(fn () => AdminLog::record('ptdf-alumni.exported', 'Exported PTDF alumni responses')),
            Action::make('openForm')
                ->label('Open the form')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('ptdf-alumni'), shouldOpenInNewTab: true),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [AlumniStats::class, AlumniByLgaChart::class, AlumniByYearChart::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
