<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('notes:purge-trash')->dailyAt('02:00');