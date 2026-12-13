<?php

namespace App\Filament\Resources\Admins;

use App\Enums\Role;
use App\Filament\Resources\Admins\Pages\ManageAdmins;
use App\Models\User;
use App\Support\AdminLog;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Administrator accounts (spec §3). Super admins only; members never appear here.
 */
class AdminResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'admins';

    protected static ?string $modelLabel = 'admin';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 20;

    protected static bool $isGloballySearchable = false;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->admins();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')
                ->email()
                ->required()
                ->maxLength(190)
                ->unique(table: 'users', column: 'email', ignoreRecord: true)
                ->dehydrateStateUsing(fn (?string $state) => mb_strtolower(trim((string) $state))),
            Select::make('role')
                ->options([
                    Role::Admin->value => 'Admin: manages members and enquiries',
                    Role::SuperAdmin->value => 'Super admin: also manages admins and settings',
                ])
                ->default(Role::Admin->value)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(['name', 'email'])->weight(FontWeight::Medium)
                    ->description(fn (User $record) => $record->email),
                TextColumn::make('role')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('last_login_at')->label('Last sign-in')->since()->placeholder('Never')->visibleFrom('md'),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn (User $record) => AdminLog::record('admin.updated', "Updated admin #{$record->id}", $record, ['role' => $record->role?->value])),
                DeleteAction::make()
                    ->before(fn (User $record) => AdminLog::record('admin.deleted', "Removed admin #{$record->id}", null, ['admin_id' => $record->id])),
            ]);
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record?->name ?? 'Admin';
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdmins::route('/'),
        ];
    }
}
