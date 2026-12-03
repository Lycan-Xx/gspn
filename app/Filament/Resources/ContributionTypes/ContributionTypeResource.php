<?php

namespace App\Filament\Resources\ContributionTypes;

use App\Filament\Resources\ContributionTypes\Pages\ManageContributionTypes;
use App\Models\ContributionType;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Ways members can contribute. Super admins only.
 * A type in use can't be deleted: switch it off instead.
 */
class ContributionTypeResource extends Resource
{
    protected static ?string $model = ContributionType::class;

    protected static ?string $navigationLabel = 'Contribution types';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static string | UnitEnum | null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->maxLength(150)
                ->unique(ignoreRecord: true)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, ?ContributionType $record) => $record ? null : $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->required()->maxLength(160)->unique(ignoreRecord: true),
            TextInput::make('sort')->numeric()->default(100),
            Toggle::make('is_active')->label('Shown to members')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('member_profiles_count')->counts('memberProfiles')->label('Members'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContributionTypes::route('/'),
        ];
    }
}
