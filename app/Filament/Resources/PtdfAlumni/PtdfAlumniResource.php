<?php

namespace App\Filament\Resources\PtdfAlumni;

use App\Filament\Exports\PtdfAlumniExporter;
use App\Filament\Resources\PtdfAlumni\Pages\ListPtdfAlumni;
use App\Filament\Resources\PtdfAlumni\Pages\ViewPtdfAlumniResponse;
use App\Models\PtdfAlumniResponse;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Answers to the "Adamawa PTDF Scholars Alumni" form at /ptdf-alumni. Kept apart from members:
 * people fill it in without an account.
 */
class PtdfAlumniResource extends Resource
{
    protected static ?string $model = PtdfAlumniResponse::class;

    protected static ?string $slug = 'ptdf-alumni';

    protected static ?string $navigationLabel = 'PTDF Alumni';

    protected static ?string $modelLabel = 'PTDF alumni response';

    protected static ?string $pluralModelLabel = 'PTDF alumni responses';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?int $navigationSort = 1;

    private static function label(string $field): string
    {
        return PtdfAlumniResponse::QUESTIONS[$field];
    }

    public static function infolist(Schema $schema): Schema
    {
        $entries = collect(PtdfAlumniResponse::QUESTIONS)->map(function (string $label, string $field) {
            $entry = TextEntry::make($field)->label($label)->placeholder('Not answered');

            return match ($field) {
                'professional_bio', 'tag_support_areas' => $entry->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line']),
                'phone', 'email' => $entry->copyable(),
                default => $entry,
            };
        })->values()->all();

        return $schema->components([
            Section::make()->columns(2)->schema([
                ...$entries,
                TextEntry::make('created_at')->label('Submitted')->dateTime('j M Y, H:i'),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')->label(self::label('full_name'))
                    ->searchable()->sortable()->weight(FontWeight::Medium)
                    ->description(fn (PtdfAlumniResponse $record) => Str::limit(collect([$record->position, $record->organisation])->filter()->implode(' · '), 40) ?: null)
                    ->wrap(),
                TextColumn::make('local_government')->label('LGA')->sortable()->searchable()->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('scholarship_year')->label('Scholarship year')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('scholarship_start_year', $direction))
                    ->limit(20)
                    ->placeholder('—')
                    ->visibleFrom('sm'),
                TextColumn::make('university')->label(self::label('university'))->sortable()->searchable()->limit(24)->placeholder('—')
                    ->visibleFrom('xl'),
                TextColumn::make('course_of_study')->label(self::label('course_of_study'))->sortable()->searchable()->limit(30)->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('area_of_specialization')->label('Specialization')->sortable()->searchable()->limit(30)->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('city_country')->label('City and country')->sortable()->searchable()->limit(30)->placeholder('—')
                    ->toggleable()
                    ->visibleFrom('2xl'),
                TextColumn::make('phone')->label(self::label('phone'))->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')->label(self::label('email'))->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('organisation')->label('Organisation')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Submitted')->date('j M Y')->sortable()->visibleFrom('2xl'),
            ])
            ->searchPlaceholder('Search name, university, course, place, phone or email')
            ->filters([
                SelectFilter::make('local_government')
                    ->label(self::label('local_government'))
                    ->multiple()
                    ->options(fn () => PtdfAlumniResponse::query()->whereNotNull('local_government')
                        ->distinct()->orderBy('local_government')->pluck('local_government', 'local_government')->all()),
                SelectFilter::make('scholarship_start_year')
                    ->label('Scholarship year (start)')
                    ->multiple()
                    ->options(fn () => PtdfAlumniResponse::query()->whereNotNull('scholarship_start_year')
                        ->distinct()->orderBy('scholarship_start_year')->pluck('scholarship_start_year', 'scholarship_start_year')->all()),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters')->color('gray'))
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('View'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()->exporter(PtdfAlumniExporter::class),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->paginated([25, 50, 100])
            ->emptyStateHeading('No responses yet')
            ->emptyStateDescription('Answers to the '.PtdfAlumniResponse::TITLE.' form at '.url('/ptdf-alumni').' appear here.');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = PtdfAlumniResponse::count();

        return $count > 0 ? (string) $count : null;
    }

    /** A plain total, so grey: green and amber badges mean something needs attention. */
    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Responses received';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPtdfAlumni::route('/'),
            'view' => ViewPtdfAlumniResponse::route('/{record}'),
        ];
    }
}
