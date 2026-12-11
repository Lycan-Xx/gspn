<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Models\MemberProfile;
use App\Support\Countries;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Read-only member page. Everything except the verification section is self-declared.
 */
class MemberInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(2)
                    ->schema([
                        Section::make('Contact')
                            ->description('Self-declared. Never shown publicly.')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('user.name')->label('Name'),
                                TextEntry::make('user.email')->label('Email')->copyable(),
                                TextEntry::make('phone')->copyable(),
                                TextEntry::make('preferred_contact')->label('Prefers'),
                                TextEntry::make('gender')->placeholder('Not given'),
                            ]),

                        Section::make('Origin and residence')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('lga.name')->label('LGA of origin'),
                                TextEntry::make('hometown')->label('Town or community'),
                                TextEntry::make('country_code')->label('Lives in')
                                    ->formatStateUsing(fn (?string $state) => Countries::name($state)),
                                TextEntry::make('city'),
                                IconEntry::make('is_returnee')->label('Returnee (studied abroad, back home)')->boolean(),
                            ]),

                        Section::make('Work')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('job_title')->placeholder('Not given'),
                                TextEntry::make('employer')->placeholder('Not given'),
                                TextEntry::make('sectors_display')
                                    ->label('Sectors')
                                    ->state(fn (MemberProfile $record) => $record->sectors
                                        ->sortByDesc('pivot.is_primary')
                                        ->map(fn ($s) => $s->name.($s->pivot->specialisation ? ' — '.$s->pivot->specialisation : '').($s->pivot->is_primary ? ' (main)' : ''))
                                        ->values()->all())
                                    ->listWithLineBreaks()
                                    ->bulleted()
                                    ->columnSpanFull(),
                                TextEntry::make('highest_qualification')->label('Highest qualification'),
                                TextEntry::make('experience_band')->label('Experience'),
                                TextEntry::make('bio')->placeholder('Not given')->columnSpanFull(),
                                TextEntry::make('career_summary')->placeholder('Not given')->columnSpanFull(),
                            ]),

                        Section::make('Expertise')
                            ->schema([
                                RepeatableEntry::make('qualifications')
                                    ->hiddenLabel()
                                    ->columns(4)
                                    ->schema([
                                        TextEntry::make('type'),
                                        TextEntry::make('title')->columnSpan(2),
                                        TextEntry::make('year')->placeholder('—'),
                                        TextEntry::make('institution')->placeholder('—')->columnSpanFull(),
                                    ])
                                    ->placeholder('No qualifications listed'),
                                TextEntry::make('skills')->badge()->placeholder('No skills listed'),
                                TextEntry::make('achievements')->placeholder('Not given'),
                                TextEntry::make('publications')->placeholder('Not given'),
                                TextEntry::make('linkedin_url')->label('LinkedIn')->url(fn ($state) => $state, true)->placeholder('Not given'),
                                TextEntry::make('website_url')->label('Website')->url(fn ($state) => $state, true)->placeholder('Not given'),
                            ]),

                        Section::make('Scholarships and programmes')
                            ->visible(fn (MemberProfile $record) => $record->programmes->isNotEmpty())
                            ->schema([
                                TextEntry::make('programmes_display')
                                    ->hiddenLabel()
                                    ->state(fn (MemberProfile $record) => $record->programmes
                                        ->map(fn ($programme) => $programme->labelWithDetails())->all())
                                    ->listWithLineBreaks()
                                    ->bulleted(),
                            ]),

                        Section::make('Contribution and availability')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('contributionTypes.name')
                                    ->label('Willing to contribute through')
                                    ->listWithLineBreaks()
                                    ->bulleted()
                                    ->placeholder('Not given'),
                                TextEntry::make('availability_display')
                                    ->label('Available for')
                                    ->state(fn (MemberProfile $record) => collect(MemberProfile::AVAILABILITY_FLAGS)
                                        ->filter(fn ($label, $flag) => $record->isAvailableFor($flag))
                                        ->values()->all())
                                    ->listWithLineBreaks()
                                    ->bulleted()
                                    ->placeholder('Nothing selected'),
                                TextEntry::make('contribution_note')->label('Notes from the member')->placeholder('None')->columnSpanFull(),
                            ]),
                    ]),

                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make()
                            ->schema([
                                ImageEntry::make('photo_path')
                                    ->hiddenLabel()
                                    ->state(fn (MemberProfile $record) => $record->photo_path ? route('admin.member-photo', $record) : null)
                                    ->circular()
                                    ->imageHeight(120)
                                    ->checkFileExistence(false)
                                    ->visible(fn (MemberProfile $record) => filled($record->photo_path)),
                                TextEntry::make('verification_status')->label('Verification')->badge(),
                                TextEntry::make('verification_note')->label('Correction requested')->visible(fn ($state) => filled($state)),
                                TextEntry::make('verifier.name')->label('Verified by')
                                    ->visible(fn (MemberProfile $record) => $record->isVerified())
                                    ->suffix(fn (MemberProfile $record) => $record->verified_at ? ' on '.$record->verified_at->format('j M Y') : ''),
                                TextEntry::make('completeness')->label('Profile complete')->suffix('%'),
                            ]),

                        Section::make('Privacy')
                            ->schema([
                                IconEntry::make('contactable_by_gspn')->label('May be contacted')->boolean(),
                                IconEntry::make('newsletter_opt_in')->label('Receives updates')->boolean(),
                                IconEntry::make('share_with_partners')->label('Share with partners')->boolean(),
                                TextEntry::make('deletion_requested_at')->label('Deletion requested')
                                    ->dateTime('j M Y')
                                    ->color('danger')
                                    ->visible(fn ($state) => filled($state)),
                            ]),

                        Section::make('Account')
                            ->schema([
                                TextEntry::make('user.status')->label('Account')->badge(),
                                TextEntry::make('created_at')->label('Registered')->dateTime('j M Y'),
                                TextEntry::make('user.last_login_at')->label('Last sign-in')->since()->placeholder('Never'),
                                TextEntry::make('user.email_verified_at')->label('Email confirmed')->dateTime('j M Y')->placeholder('Not yet'),
                            ]),

                        Section::make('Admin notes')
                            ->schema([
                                RepeatableEntry::make('adminNotes')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('body')->hiddenLabel(),
                                        TextEntry::make('author.name')->hiddenLabel()->size('xs')->color('gray')
                                            ->suffix(fn ($record) => ' · '.$record->created_at->format('j M Y')),
                                    ])
                                    ->placeholder('No notes yet'),
                            ]),
                    ]),
            ]);
    }
}
