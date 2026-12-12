<?php

use App\Actions\Register\ExpireRegisterShifts;
use App\Models\SystemErrorLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('register:close-expired', function (ExpireRegisterShifts $expire): void {
    $this->info('Shift ditutup otomatis: '.$expire->execute());
})->purpose('Close expired cashier shifts for later cash reconciliation');

Schedule::command('register:close-expired')->everyMinute()->withoutOverlapping(5);
Schedule::command('model:prune', ['--model' => [SystemErrorLog::class]])->daily();
