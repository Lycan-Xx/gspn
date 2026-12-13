<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Placeholder for the email newsletter (spec §7.4 "Outreach", Phase 2). Shown in the menu,
 * marked "In development", so admins can see it is coming; nothing on it works yet.
 */
class Newsletter extends Page
{
    protected string $view = 'filament.pages.newsletter';

    protected static ?string $slug = 'newsletter';

    protected static ?string $title = 'Email newsletter';

    protected static ?string $navigationLabel = 'Newsletter';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?int $navigationSort = 2;

    public const BADGE = 'In development';

    public static function getNavigationBadge(): ?string
    {
        return self::BADGE;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'This section is still being built';
    }

    public function getSubheading(): ?string
    {
        return 'Send news and invitations to members who opted in. This section is still being built.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('compose')
                ->label('New newsletter')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->disabled()
                ->tooltip(self::BADGE),
        ];
    }

    /**
     * What the section will do, for the page body.
     *
     * @return list<array{icon: Heroicon, title: string, body: string}>
     */
    public function plannedFeatures(): array
    {
        return [
            ['icon' => Heroicon::OutlinedPencilSquare, 'title' => 'Write and preview', 'body' => 'Subject, preview text and a formatted message, with a test send to your own inbox first.'],
            ['icon' => Heroicon::OutlinedUserGroup, 'title' => 'Choose who gets it', 'body' => 'All members who opted in, or a group filtered by sector, country or LGA.'],
            ['icon' => Heroicon::OutlinedPaperAirplane, 'title' => 'Send and track', 'body' => 'Sent through Resend, with delivery status and a record of every newsletter sent.'],
            ['icon' => Heroicon::OutlinedNoSymbol, 'title' => 'Unsubscribes handled', 'body' => 'Every email has an unsubscribe link, and opting out updates the member’s preference here.'],
        ];
    }
}
