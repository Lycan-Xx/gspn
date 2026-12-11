<?php

namespace App\Filament\Resources\Programmes;

use App\Enums\ProgrammeType;
use App\Filament\Resources\Programmes\Pages\ManageProgrammes;
use App\Models\Programme;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Scholarships and events (e.g. the PTDF scholarship). Each active one has a public page with a
 * link to share; members add the ones they took part in on their Expertise page.
 */
class ProgrammeResource extends Resource
{
    protected static ?string $model = Programme::class;

    protected static ?string $navigationLabel = 'Scholarships & events';

    protected static ?string $modelLabel = 'scholarship or event';

    protected static ?string $pluralModelLabel = 'scholarships & events';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')
                ->required()
                ->maxLength(150)
                ->unique(ignoreRecord: true)
                ->placeholder('PTDF Scholarship')
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, ?Programme $record) => $record ? null : $set('slug', Str::slug((string) $state))),
            Select::make('type')
                ->options(ProgrammeType::class)
                ->default(ProgrammeType::Scholarship)
                ->required()
                ->native(),
            TextInput::make('slug')
                ->label('Link')
                ->prefix(url('/programmes').'/')
                ->required()
                ->maxLength(160)
                ->alphaDash()
                ->unique(ignoreRecord: true)
                ->helperText('Changing it breaks links you have already shared.'),
            TextInput::make('sponsor')
                ->label('Sponsor or organiser')
                ->maxLength(150)
                ->placeholder('Petroleum Technology Development Fund'),
            Textarea::make('summary')
                ->label('Message on its page')
                ->helperText('Shown on the public page and the home page. Say who it is for and why they should register.')
                ->maxLength(600)
                ->rows(3)
                ->columnSpanFull(),
            TextInput::make('sort')->numeric()->default(100),
            Toggle::make('is_active')
                ->label('Open: page is public and members can add it')
                ->default(true),
            Toggle::make('is_featured')
                ->label('Feature on the home page')
                ->helperText('The first featured one, in sort order, is shown.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (Programme $record) => $record->sponsor),
                TextColumn::make('type')->badge(),
                TextColumn::make('member_profiles_count')->counts('memberProfiles')->label('Members'),
                TextColumn::make('link')
                    ->state(fn (Programme $record) => $record->publicUrl())
                    ->copyable()
                    ->copyMessage('Link copied')
                    ->limit(40)
                    ->color('gray'),
                IconColumn::make('is_active')->label('Open')->boolean(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
            ])
            ->recordActions([
                Action::make('members')
                    ->label('Members')
                    ->icon(Heroicon::OutlinedUsers)
                    ->url(fn (Programme $record) => route('filament.admin.resources.members.index', [
                        'filters' => ['programmes' => ['values' => [$record->id]]],
                    ])),
                Action::make('open')
                    ->label('Page')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Programme $record) => $record->publicUrl(), shouldOpenInNewTab: true)
                    ->visible(fn (Programme $record) => $record->is_active),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProgrammes::route('/'),
        ];
    }
}
