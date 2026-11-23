<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sms:dispatch-due')->everyMinute()->withoutOverlapping();
Schedule::command('sms:reconcile-delivery')->everyMinute()->withoutOverlapping();

Schedule::command('ops:heartbeat')->everyMinute()->withoutOverlapping();

Schedule::command('repairs:purge-unlocks')->daily()->withoutOverlapping();
