<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tm:backup')->dailyAt('03:30');
Schedule::command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();
