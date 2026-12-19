<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use App\Enums\CampaignAudience;
use App\Enums\CampaignType;
use App\Models\Lga;
use App\Models\Sector;
use App\Support\Countries;
use App\Support\Outreach\AudienceResolver;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Message')
                ->columns(2)
                ->schema([
                    Select::make('type')
                        ->label('Type')
                        ->options(self::typeOptions())
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, $state): void {
                            $type = $state instanceof CampaignType ? $state : (CampaignType::tryFrom((string) $state) ?? CampaignType::Newsletter);
                            $set('audience', CampaignAudience::forType($type)[0]->value);
                            if ($type === CampaignType::Invitation) {
                                $set('filters', []);
                            }
                        }),
                    Select::make('audience')
                        ->label('Send to')
                        ->options(fn (Get $get) => self::audienceOptions($get('type')))
                        ->required()
                        ->live(),
                    TextInput::make('subject')
                        ->label('Subject line')
                        ->required()
                        ->maxLength(150)
                        ->columnSpanFull(),
                    TextInput::make('preview_text')
                        ->label('Preview text')
                        ->maxLength(150)
                        ->columnSpanFull()
                        ->helperText('The short snippet shown next to the subject in most inboxes. Optional.'),
                    RichEditor::make('body_html')
                        ->label('Message')
                        ->required()
                        ->columnSpanFull(),
                ]),
            Section::make('Audience filters')
                ->description('Leave all blank to include every opted-in member. Only members matching every chosen filter receive the campaign.')
                ->visible(fn (Get $get) => self::audience($get) === CampaignAudience::Filtered)
                ->schema([
                    Select::make('filters.sectors')
                        ->label('Sector')
                        ->multiple()
                        ->searchable()
                        ->options(fn () => Sector::query()->orderBy('sort')->pluck('name', 'id')->all()),
                    Select::make('filters.countries')
                        ->label('Country of residence')
                        ->multiple()
                        ->searchable()
                        ->options(Countries::options()),
                    Select::make('filters.lgas')
                        ->label('LGA of origin')
                        ->multiple()
                        ->searchable()
                        ->options(fn () => Lga::query()->orderBy('name')->pluck('name', 'id')->all()),
                ]),
            Placeholder::make('estimated_recipients')
                ->label('Estimated recipients')
                ->content(fn (Get $get) => self::estimate($get)),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        $options = [];
        foreach (CampaignType::cases() as $type) {
            $options[$type->value] = $type->getLabel();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function audienceOptions(mixed $type): array
    {
        $type = $type instanceof CampaignType ? $type : (CampaignType::tryFrom((string) $type) ?? CampaignType::Newsletter);

        $options = [];
        foreach (CampaignAudience::forType($type) as $audience) {
            $options[$audience->value] = $audience->getLabel();
        }

        return $options;
    }

    private static function type(Get $get): CampaignType
    {
        $type = $get('type');

        return $type instanceof CampaignType ? $type : (CampaignType::tryFrom((string) $type) ?? CampaignType::Newsletter);
    }

    private static function audience(Get $get): CampaignAudience
    {
        $audience = $get('audience');

        if ($audience instanceof CampaignAudience) {
            return $audience;
        }

        $allowed = CampaignAudience::forType(self::type($get));

        return CampaignAudience::tryFrom((string) $audience) ?? $allowed[0];
    }

    private static function estimate(Get $get): string
    {
        $type = self::type($get);
        $audience = self::audience($get);
        $filters = $audience === CampaignAudience::Filtered ? (array) ($get('filters') ?? []) : [];

        $count = app(AudienceResolver::class)->count($type, $audience, $filters);

        $note = match ($audience) {
            CampaignAudience::Invitees => 'Contacts imported or invited who have not registered yet, and who have not unsubscribed.',
            CampaignAudience::Members => 'Registered members who have opted in to the newsletter.',
            CampaignAudience::Filtered => 'Opted-in members matching the filters above.',
        };

        return "{$count} recipient".($count === 1 ? '' : 's').". {$note} Contacts are synced to Resend when the campaign is sent.";
    }
}
