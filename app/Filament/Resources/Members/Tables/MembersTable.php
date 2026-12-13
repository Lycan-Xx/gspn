<?php

namespace App\Filament\Resources\Members\Tables;

use App\Enums\ExperienceBand;
use App\Enums\Qualification;
use App\Enums\VerificationStatus;
use App\Filament\Exports\MemberExporter;
use App\Filament\Resources\Members\Actions\MemberActions;
use App\Models\MemberProfile;
use App\Support\AdminLog;
use App\Support\Countries;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium)
                    ->description(fn (MemberProfile $record) => Str::limit((string) $record->job_title, 36) ?: null)
                    ->wrap(),
                TextColumn::make('primary_sector')
                    ->label('Main sector')
                    ->state(fn (MemberProfile $record) => $record->primarySector()?->labelWithField())
                    ->wrap()
                    ->limit(40)
                    ->visibleFrom('xl'),
                TextColumn::make('country_code')
                    ->label('Lives in')
                    ->formatStateUsing(fn (?string $state) => Countries::name($state))
                    ->description(fn (MemberProfile $record) => $record->city)
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('lga.name')
                    ->label('LGA')
                    ->sortable()
                    ->visibleFrom('xl'),
                TextColumn::make('highest_qualification')
                    ->label('Qualification')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('experience_band')
                    ->label('Experience')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('verification_status')
                    ->label('Status')
                    ->badge()
                    ->sortable()
                    ->visibleFrom('sm'),
                TextColumn::make('completeness')
                    ->label('Complete')
                    ->suffix('%')
                    ->numeric()
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('2xl'),
                IconColumn::make('contactable_by_gspn')
                    ->label('Contactable')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Registered')
                    ->date('j M Y')
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('2xl'),
                // Hidden but searchable, so the table search finds phones, titles and skills too
                TextColumn::make('phone')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('job_title')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                // Specialisations, including the field members type for "Other Professional Areas"
                TextColumn::make('specialisations')
                    ->label('Specialisations')
                    ->state(fn (MemberProfile $record) => $record->sectors->pluck('pivot.specialisation')->filter()->implode('; '))
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas(
                        'sectors',
                        fn (Builder $sectors) => $sectors->whereRaw('lower(member_sector.specialisation) like ?', ['%'.mb_strtolower($search).'%']),
                    ))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->searchPlaceholder('Search name, email, phone, job title or field')
            ->filters([
                SelectFilter::make('sectors')
                    ->label('Sector')
                    ->relationship('sectors', 'name')
                    ->multiple()
                    ->preload(),
                SelectFilter::make('country_code')
                    ->label('Country of residence')
                    ->options(Countries::options())
                    ->multiple()
                    ->searchable(),
                SelectFilter::make('lga')
                    ->label('LGA of origin')
                    ->relationship('lga', 'name')
                    ->multiple()
                    ->preload(),
                SelectFilter::make('highest_qualification')
                    ->label('Qualification')
                    ->options(Qualification::class)
                    ->multiple(),
                SelectFilter::make('experience_band')
                    ->label('Experience')
                    ->options(ExperienceBand::class)
                    ->multiple(),
                SelectFilter::make('contributionTypes')
                    ->label('Way to contribute')
                    ->relationship('contributionTypes', 'name')
                    ->multiple()
                    ->preload(),
                SelectFilter::make('available_for')
                    ->label('Available for')
                    ->options(MemberProfile::AVAILABILITY_FLAGS)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->where('availability->'.$data['value'], true)
                        : $query),
                SelectFilter::make('verification_status')
                    ->label('Status')
                    ->options(VerificationStatus::class),
                SelectFilter::make('min_completeness')
                    ->label('Profile complete')
                    ->options([40 => '40% or more', 60 => '60% or more', 80 => '80% or more', 100 => '100%'])
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->where('completeness', '>=', (int) $data['value'])
                        : $query),
                TernaryFilter::make('is_returnee')->label('Returnee'),
                TernaryFilter::make('contactable_by_gspn')->label('May be contacted'),
                Filter::make('registered')
                    ->schema([
                        DatePicker::make('from')->label('Registered from'),
                        DatePicker::make('until')->label('Registered until'),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            // A slide-over keeps the twelve filters out of the way, so search, filters and columns
            // share one toolbar row on every screen size.
            ->filtersLayout(FiltersLayout::Modal)
            ->filtersTriggerAction(fn (Action $action) => $action->slideOver()->label('Filters')->button()->color('gray'))
            ->filtersFormColumns(['default' => 1, 'sm' => 2])
            ->filtersFormWidth(Width::ThreeExtraLarge)
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('View'),
                ActionGroup::make([
                    MemberActions::verify(),
                    MemberActions::requestCorrection(),
                    MemberActions::contact(),
                    MemberActions::addNote(),
                    MemberActions::suspend(),
                    MemberActions::reactivate(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(MemberExporter::class)
                        ->after(fn () => AdminLog::record('members.exported', 'Exported selected members')),
                    BulkAction::make('verifySelected')
                        ->label('Mark as verified')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->requiresConfirmation()
                        ->modalDescription('Only do this for profiles you have checked. Members are not emailed.')
                        ->action(function (Collection $records) {
                            $records->each(fn (MemberProfile $record) => $record->update([
                                'verification_status' => VerificationStatus::Verified,
                                'verified_at' => now(),
                                'verified_by' => auth()->id(),
                            ]));

                            AdminLog::record('members.verified_bulk', 'Verified '.$records->count().' members', null, [
                                'member_ids' => $records->pluck('user_id')->all(),
                            ]);
                            Notification::make()->title($records->count().' profiles verified')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->emptyStateHeading('No members yet')
            ->emptyStateDescription('Members appear here as soon as they register.')
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->paginated([25, 50, 100]);
    }
}
