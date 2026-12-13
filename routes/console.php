<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::command('compliance:expire-imports')->hourly()->withoutOverlapping();
Schedule::command('compliance:expire-evidence')->hourly()->withoutOverlapping();
Schedule::command('compliance:run-tasks')->hourly()->withoutOverlapping();
