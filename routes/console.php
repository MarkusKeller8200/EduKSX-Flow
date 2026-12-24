<?php

use Illuminate\Support\Facades\Schedule;

// Fristen und Termine mindestens alle 15 Minuten (NF-01); wiederholbar, denn der Motor führt nur aus, was noch offen ist
Schedule::command('flow:motor')->everyFifteenMinutes()->name('flow-engine')->withoutOverlapping()->onOneServer();
Schedule::command('flow:ereignisse-zustellen')->everyMinute()->name('flow-outbox')->withoutOverlapping()->onOneServer();
Schedule::command('flow:aufraeumen')->dailyAt('03:20')->name('flow-retention')->withoutOverlapping()->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->dailyAt('04:10')->name('flow-failed-jobs')->onOneServer();
