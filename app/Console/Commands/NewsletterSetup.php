<?php

namespace App\Console\Commands;

use App\Support\Resend\ResendGateway;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Prepares the Resend account for outreach: makes sure the three segments exist (Invitees,
 * Members, Filtered — Resend Free allows three) and prints their ids for the .env file.
 * Safe to run again once the sending domain is verified.
 */
#[Signature('newsletter:setup {--show : Only show the current segment ids}')]
#[Description('Create or find the Resend segments used by contacts and campaigns')]
class NewsletterSetup extends Command
{
    public function handle(ResendGateway $resend): int
    {
        if (! $resend->configured()) {
            $this->error('RESEND_API_KEY is not set. Add a Full access Resend API key first.');

            return self::FAILURE;
        }

        $names = config('gspn.resend.segment_names');
        $envKeys = [
            'invitees' => 'RESEND_SEGMENT_INVITEES',
            'members' => 'RESEND_SEGMENT_MEMBERS',
            'filtered' => 'RESEND_SEGMENT_FILTERED',
        ];

        foreach ($envKeys as $key => $env) {
            if (! $this->option('show')) {
                $id = $resend->ensureSegment($names[$key]);
                $this->line("{$names[$key]}: {$id}");
            }

            $this->line("{$env}=".(config("gspn.resend.segments.{$key}") ?: '(set the id above)'));
        }

        if (! $resend->sendingEnabled()) {
            $this->newLine();
            $this->warn('Sending is not switched on yet: set MAIL_FROM_ADDRESS to your verified domain and MAIL_MAILER=resend when the domain is ready.');
        }

        $this->newLine();
        $this->info('Webhook: add '.url('/webhooks/resend').' in Resend (Contacts, Emails and Broadcasts events) and copy its signing secret to RESEND_WEBHOOK_SECRET.');

        return self::SUCCESS;
    }
}
