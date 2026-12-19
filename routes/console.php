<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fallback for missed Resend unsubscribe webhooks (spec §6 "Outreach").
Schedule::command('newsletter:reconcile')->dailyAt('03:00');
