<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:send-wa-notifications')
    ->everyMinute()
    ->withoutOverlapping();
