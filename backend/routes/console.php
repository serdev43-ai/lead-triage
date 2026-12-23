<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('leads:tick')->everyMinute()->withoutOverlapping(5);
