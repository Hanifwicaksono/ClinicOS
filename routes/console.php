<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:queue-reminders')->hourly()->withoutOverlapping();
Schedule::command('care:queue-reminders')->everyMinute()->withoutOverlapping();

Schedule::command('patients:queue-reminders')->everyMinute()->withoutOverlapping();
Schedule::command('voice:purge')->hourly()->withoutOverlapping();

Schedule::command('edge:sync')->everyMinute()->withoutOverlapping()->when(fn (): bool => (bool) config('edge.enabled'));
Schedule::command('edge:backup')->dailyAt('21:30')->withoutOverlapping()->when(fn (): bool => (bool) config('edge.enabled'));

$reconcilesPayments = fn (): bool => ! config('edge.enabled') && filled(config('services.doku.client_id'));
Schedule::command('payments:reconcile')->everyMinute()->withoutOverlapping(10)->when($reconcilesPayments);
Schedule::command('payments:reconcile --late')->hourly()->withoutOverlapping(10)->when($reconcilesPayments);
