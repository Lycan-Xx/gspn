<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use App\Enums\CampaignAudience;
use App\Enums\CampaignType;
use App\Models\Campaign;
use App\Models\Lga;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Support\Countries;
use App\Support\Outreach\AudienceResolver;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class CampaignInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Campaign')
                ->columns(2)
                ->schema([
                    TextEntry::make('subject')
                        ->columnSpanFull()
                        ->weight(FontWeight::Medium),
                    TextEntry::make('type')->badge(),
                    TextEntry::make('audience')->label('Audience')->badge(),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('recipient_count')->label('Recipients')->placeholder('Not sent yet'),
                    TextEntry::make('scheduled_at')->label('Scheduled for')->dateTime('j M Y, H:i')->placeholder('—'),
                    TextEntry::make('sent_at')->label('Sent')->dateTime('j M Y, H:i')->placeholder('—'),
                    TextEntry::make('creator.name')->label('Created by')->placeholder('—'),
                    TextEntry::make('preview_text')->label('Preview text')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('filters')
                        ->label('Audience filters')
                        ->state(fn (Campaign $record) => self::describeFilters((array) ($record->filters ?? [])))
                        ->placeholder('None — every opted-in member')
                        ->visible(fn (Campaign $record) => $record->audience === CampaignAudience::Filtered)
                        ->columnSpanFull(),
                    TextEntry::make('selected_members')
                        ->label('Selected members')
                        ->state(fn (Campaign $record) => self::describeSelectedMembers((array) ($record->filters ?? [])))
                        ->placeholder('None selected')
                        ->visible(fn (Campaign $record) => $record->audience === CampaignAudience::Selected)
                        ->columnSpanFull(),
                    TextEntry::make('error_message')
                        ->label('What went wrong')
                        ->columnSpanFull()
                        ->visible(fn (Campaign $record) => filled($record->error_message)),
                    TextEntry::make('resend_broadcast_id')
                        ->label('Resend broadcast')
                        ->state(fn (Campaign $record) => $record->resend_broadcast_id)
                        ->url(fn (Campaign $record) => 'https://resend.com/broadcasts/'.$record->resend_broadcast_id, shouldOpenInNewTab: true)
                        ->color('primary')
                        ->visible(fn (Campaign $record) => filled($record->resend_broadcast_id))
                        ->columnSpanFull(),
                ]),
            Section::make('Message')
                ->schema([
                    TextEntry::make('body_html')
                        ->hiddenLabel()
                        ->html()
                        ->columnSpanFull(),
                ])
                ->visible(fn (Campaign $record) => filled($record->body_html)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private static function describeFilters(array $filters): ?string
    {
        $filters = AudienceResolver::normalizeFilters($filters);
        $parts = [];

        if ($filters['sectors'] !== []) {
            $parts[] = 'Sectors: '.Sector::whereIn('id', $filters['sectors'])->pluck('name')->implode(', ');
        }
        if ($filters['countries'] !== []) {
            $parts[] = 'Countries: '.collect($filters['countries'])->map(fn (string $code) => Countries::name($code) ?? $code)->implode(', ');
        }
        if ($filters['lgas'] !== []) {
            $parts[] = 'LGAs: '.Lga::whereIn('id', $filters['lgas'])->pluck('name')->implode(', ');
        }

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private static function describeSelectedMembers(array $filters): ?string
    {
        $profiles = app(AudienceResolver::class)
            ->profiles(CampaignType::Newsletter, CampaignAudience::Selected, $filters)
            ->with('user')
            ->get()
            ->sortBy(fn (MemberProfile $profile): string => mb_strtolower((string) ($profile->user?->name ?? '')))
            ->values();

        if ($profiles->isEmpty()) {
            return null;
        }

        $labels = $profiles->take(40)->map(function (MemberProfile $profile): string {
            $name = trim((string) ($profile->user?->name ?? ''));
            $email = (string) ($profile->user?->email ?? '');

            return $name ? "{$name} ({$email})" : $email;
        });

        $remaining = $profiles->count() - $labels->count();
        $summary = $labels->implode(', ');

        if ($remaining > 0) {
            $summary .= " and {$remaining} more";
        }

        return "{$profiles->count()} selected: {$summary}";
    }
}
