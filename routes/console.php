<?php

use Illuminate\Support\Facades\Schedule;

// Fristen und Termine mindestens alle 15 Minuten (NF-01); wiederholbar, denn der Motor führt nur aus, was noch offen ist
Schedule::command('flow:motor')->everyFifteenMinutes()->name('flow-engine')->withoutOverlapping()->onOneServer();
Schedule::command('flow:ereignisse-zustellen')->everyMinute()->name('flow-outbox')->withoutOverlapping()->onOneServer();
// Hinweise an Funktionspostfächer: höchstens einmal je Werktag, nur wenn eingeschaltet
Schedule::command('flow:hinweise-senden')->weekdays()->at('07:00')->name('flow-notice-mail')->withoutOverlapping()->onOneServer();
Schedule::command('flow:aufraeumen')->dailyAt('03:20')->name('flow-retention')->withoutOverlapping()->onOneServer();
// Tägliche Kopie der SQLite-Datenbank im Volume; PostgreSQL sichert der Betrieb (docs/BETRIEB.md)
Schedule::command('flow:sichern')->dailyAt('01:30')->name('flow-backup')->withoutOverlapping()->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->dailyAt('04:10')->name('flow-failed-jobs')->onOneServer();
