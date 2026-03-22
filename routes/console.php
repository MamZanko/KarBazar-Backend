<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Scheduled Tasks ────────────────────────────────────────

// Deactivate expired discounts every hour
Schedule::command('discounts:expire')->hourly();

// Clean up expired sponsorships daily
Schedule::command('sponsorships:expire')->daily();

// Prune old read notifications (older than 90 days) weekly
Schedule::command('notifications:prune')->weekly();

// Prune stale personal access tokens daily
Schedule::command('sanctum:prune-expired --hours=168')->daily();
