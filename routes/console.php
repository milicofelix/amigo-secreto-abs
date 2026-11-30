<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('amigo-secreto:notificacoes')->everyMinute()->withoutOverlapping(5);
Schedule::command('amigo-secreto:chat avisos')->everyMinute()->withoutOverlapping(5);
Schedule::command('amigo-secreto:chat limpar')->daily()->withoutOverlapping(10);
Schedule::command('amigo-secreto:solicitacoes-organizador avisos')->everyMinute()->withoutOverlapping(5);
Schedule::command('amigo-secreto:solicitacoes-organizador limpar')->daily()->withoutOverlapping(10);

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
