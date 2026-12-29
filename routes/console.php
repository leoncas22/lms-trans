<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('break-glass:record-expired')->everyMinute()->withoutOverlapping();
