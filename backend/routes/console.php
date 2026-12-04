<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tâche planifiée : Nettoyage automatique des sessions expirées toutes les heures
Schedule::command('sessions:cleanup')->hourly()->description('Nettoyage des sessions expirées');
