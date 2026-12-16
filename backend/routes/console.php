<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('attendance:check-incomplete')->everyFifteenMinutes();
Schedule::command('attendance:remind-upcoming-shifts')->everyFifteenMinutes();
Schedule::command('storage:prune-expired')->daily();
