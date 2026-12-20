<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use App\Enums\CampaignAudience;
use App\Enums\CampaignType;
use App\Models\Lga;
use App\Models\MemberProfile;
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
use Illuminate\Database\Eloquent\Builder;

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
            Section::make('Selected members')
                ->description('Search by name or email and pick the opted-in members who should receive this campaign.')
                ->visible(fn (Get $get) => self::audience($get) === CampaignAudience::Selected)
                ->schema([
                    Select::make('filters.member_ids')
                        ->label('Members')
                        ->multiple()
                        ->searchable()
                        ->required()
                        ->live()
                        ->getSearchResultsUsing(fn (?string $search): array => self::searchMemberOptions((string) $search))
                        ->getOptionLabelsUsing(fn (mixed $values): array => self::selectedMemberLabels(is_array($values) ? $values : []))
                        ->helperText('Only opted-in members with active accounts are listed. Anyone who opts out or requests deletion is skipped at send time.'),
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

    /**
     * @return array<string, string>
     */
    public static function searchMemberOptions(string $search): array
    {
        $query = app(AudienceResolver::class)
            ->profiles(CampaignType::Newsletter, CampaignAudience::Members)
            ->with('user');

        $terms = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($terms as $term) {
            $like = '%'.$term.'%';

            $query->whereHas('user', fn (Builder $user) => $user->where(
                fn (Builder $name) => $name->whereLike('name', $like)->orWhereLike('email', $like),
            ));
        }

        return $query
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->sortBy(fn (MemberProfile $profile): string => mb_strtolower((string) ($profile->user?->name ?? '')))
            ->mapWithKeys(fn (MemberProfile $profile): array => [$profile->id => self::memberOptionLabel($profile)])
            ->all();
    }

    /**
     * @param  array<int|string, mixed>  $memberIds
     * @return array<int, string>
     */
    public static function selectedMemberLabels(array $memberIds): array
    {
        $ids = AudienceResolver::normalizeFilters(['member_ids' => $memberIds])['member_ids'];

        if ($ids === []) {
            return [];
        }

        return MemberProfile::query()
            ->whereIn('id', $ids)
            ->with('user')
            ->get()
            ->mapWithKeys(fn (MemberProfile $profile): array => [$profile->id => self::memberOptionLabel($profile)])
            ->all();
    }

    private static function memberOptionLabel(MemberProfile $profile): string
    {
        $name = trim((string) ($profile->user?->name ?? ''));
        $email = (string) ($profile->user?->email ?? '');

        return $name ? "{$name} ({$email})" : $email;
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
        $filters = in_array($audience, [CampaignAudience::Filtered, CampaignAudience::Selected], true)
            ? (array) ($get('filters') ?? [])
            : [];

        $count = app(AudienceResolver::class)->count($type, $audience, $filters);

        $note = match ($audience) {
            CampaignAudience::Invitees => 'Contacts imported or invited who have not registered yet, and who have not unsubscribed.',
            CampaignAudience::Members => 'Registered members who have opted in to the newsletter.',
            CampaignAudience::Filtered => 'Opted-in members matching the filters above.',
            CampaignAudience::Selected => 'Opted-in members you selected by hand.',
        };

        return "{$count} recipient".($count === 1 ? '' : 's').". {$note} Contacts are synced to Resend when the campaign is sent.";
    }
}
