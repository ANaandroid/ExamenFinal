<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Recordatorios por correo. En el servidor hay que programar el cron:
| * * * * * php /ruta/a/vetcare/artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('vetcare:send-appointment-reminders')->hourly()->withoutOverlapping();
Schedule::command('vetcare:send-vaccination-reminders')->dailyAt('09:00')->withoutOverlapping();
