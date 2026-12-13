<?php

namespace App\Filament\Resources\Enquiries;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Models\Enquiry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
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
use UnitEnum;

/**
 * Messages from the public contact form (spec §7.4 "Enquiries").
 */
class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;

    protected static ?string $slug = 'enquiries';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'Network';

    protected static ?int $navigationSort = 2;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->schema([
                    TextEntry::make('name'),
                    TextEntry::make('email')->copyable(),
                    TextEntry::make('subject')->columnSpanFull(),
                    TextEntry::make('message')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-line']),
                    TextEntry::make('created_at')->label('Received')->dateTime('j M Y, H:i'),
                    TextEntry::make('status')->badge(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('subject')->searchable()->weight(FontWeight::Medium)->limit(60)->wrap()
                    ->description(fn (Enquiry $record) => $record->name.' · '.$record->email),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Received')->since()->sortable()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('status')->options(EnquiryStatus::class)->default(EnquiryStatus::New->value),
            ])
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('View'),
                self::replyAction()->hiddenLabel()->tooltip('Reply'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->paginated([25, 50, 100])
            ->emptyStateHeading('No enquiries')
            ->emptyStateDescription('Messages sent through the contact form appear here.');
    }

    public static function replyAction(): Action
    {
        return Action::make('reply')
            ->label('Reply')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->url(fn (Enquiry $record) => 'mailto:'.$record->email.'?subject='.rawurlencode('Re: '.$record->subject))
            ->openUrlInNewTab();
    }

    public static function getNavigationBadge(): ?string
    {
        $new = Enquiry::where('status', EnquiryStatus::New->value)->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New enquiries';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),
            'view' => ViewEnquiry::route('/{record}'),
        ];
    }
}
