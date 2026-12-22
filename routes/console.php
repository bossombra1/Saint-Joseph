<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('chat:prune-stale')->hourly();

// Requires a running Laravel scheduler in the deployment environment.
Schedule::command('facebook:sync')->everyFiveMinutes()->withoutOverlapping();

