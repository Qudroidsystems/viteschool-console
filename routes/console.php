<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('schools:check')->everyTenMinutes()->withoutOverlapping(30);
