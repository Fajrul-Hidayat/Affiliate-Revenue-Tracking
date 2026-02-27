<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Schedule
|--------------------------------------------------------------------------
| Weekly PDF report: every Monday at 08:00 (generates previous week)
| Exchange rates:    every day at 01:00
|
*/

Schedule::command('reports:generate-weekly')->weeklyOn(1, '08:00');
Schedule::command('exchange-rates:update')->dailyAt('01:00');
