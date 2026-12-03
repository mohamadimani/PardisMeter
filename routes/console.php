<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Analytics maintenance.
|
| These only run if a cron entry calls `schedule:run` every minute. On cPanel
| that is one line in Cron Jobs — see the note in the analytics dashboard.
| Without it nothing breaks: the dashboard reads raw rows for recent ranges and
| only needs the rollup for periods older than the retention window.
*/

// Just after midnight, so "yesterday" is complete. --days=2 also rewrites
// today's partial row, and repairs yesterday if the run was missed.
Schedule::command('analytics:aggregate --days=2')->dailyAt('00:20');

// Weekly rather than daily: the delete is the only heavy write here, and there
// is no reason to pay for it every night.
Schedule::command('analytics:prune --days=90')->weeklyOn(5, '03:30');


// Deliver due personal work reminders to the admin notification center.
// The lock expires after 5 minutes: the default (24h) let one crashed run
// silence every reminder for a day.
Schedule::command('work-reminders:notify')->everyMinute()->withoutOverlapping(5);

// The host has no long-running queue worker (QUEUE_CONNECTION=database), so
// anything queued would wait forever. Drain the queue once a minute instead.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(5);

// Morning report (App\Support\ExecutiveReport): built at 09:00 Tehran and
// stored, so the page opens instantly. Opening the page also builds it if the
// schedule has not run yet; the service's lock and the unique date stop
// duplicates.
Schedule::command('morning-report:generate')->dailyAt('09:00')->timezone('Asia/Tehran')->withoutOverlapping(10);
