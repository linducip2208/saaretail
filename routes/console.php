<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mode SaaS database-per-tenant: job operasional milik tenant dijalankan
// via saas:for-each-tenant agar memakai database tenant yang benar
// (restorasi konteks + purge per tenant). Job central tetap langsung.
Schedule::command('saas:for-each-tenant pos:escalate-overdue')->hourly();
Schedule::command('saas:for-each-tenant pos:send-notifications')->everyFiveMinutes();
Schedule::command('saas:for-each-tenant pos:send-reminders')->dailyAt('08:00');
Schedule::command('pos:backup-database')->dailyAt('02:00'); // backup CENTRAL
Schedule::command('saas:for-each-tenant saas:backup-tenant')->weeklyOn(0, '01:00'); // backup per tenant
Schedule::command('saas:for-each-tenant pos:auto-po')->dailyAt('07:00');
Schedule::command('saas:for-each-tenant pos:check-expiry')->dailyAt('06:00');
Schedule::command('saas:for-each-tenant pos:archive-data')->dailyAt('04:00');
Schedule::command('pos:cloud-backup')->dailyAt('03:00'); // arsip central
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('01:30');
Schedule::command('seo:indexnow')->dailyAt('02:45')->withoutOverlapping();
Schedule::command('seo:google-index')->dailyAt('03:00')->withoutOverlapping();
// SEO per tenant (domain primer + konten CMS published masing-masing tenant).
Schedule::command('saas:for-each-tenant seo:indexnow')->weeklyOn(0, '02:30');
Schedule::command('saas:for-each-tenant pos:birthday-rewards')->dailyAt('08:30');
Schedule::command('saas:for-each-tenant pos:update-promos')->hourly();
Schedule::command('saas:for-each-tenant pos:send-daily-report')->dailyAt('07:00');
Schedule::command('saas:collect-usage')->dailyAt('01:15'); // snapshot usage (panel + enforcement kuota)
Schedule::command('saas:billing-cycle')->dailyAt('00:30'); // lifecycle + scheduled + recurring invoice + dunning
Schedule::command('saas:notifications:retry')->everyFiveMinutes(); // retry notifikasi failed (maks 3x)
Schedule::command('saas:monitor')->everyFifteenMinutes(); // monitoring DB/queue/provisioning + alert
Schedule::command('saas:events:process')->everyMinute()->withoutOverlapping(); // outbox event -> webhook company
Schedule::command('saas:for-each-tenant finance:sync-rates')->dailyAt('01:45')
    ->when(fn () => trim((string) config('saas.exchange_rate_sync.url', '')) !== ''); // sinkron kurs API eksternal (opsional)
