<?php

use App\Services\CoupleNotificationService;
use App\Services\RecurringTransactionService;
use App\Services\WebPushService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('duofin:send-due-reminders', function (CoupleNotificationService $service) {
    $count = $service->sendDueReminders();
    $this->info("Lembretes de vencimento enviados: {$count}");
})->purpose('Envia lembretes in-app e push para despesas pendentes com vencimento hoje ou amanhã');

Artisan::command('duofin:process-recurring', function (RecurringTransactionService $service) {
    $count = $service->syncAllWorkspaces();
    $this->info("Lançamentos recorrentes gerados: {$count}");
})->purpose('Gera automaticamente lançamentos recorrentes ativos até o fim do mês atual');

Artisan::command('duofin:vapid-keys', function (WebPushService $webPush) {
    $keys = $webPush->generateVapidKeys();
    $this->line('VAPID_PUBLIC_KEY='.$keys['public_key']);
    $this->line('VAPID_PRIVATE_KEY='.$keys['private_key']);
})->purpose('Gera um novo par de chaves VAPID P-256 para Web Push');

Schedule::command('duofin:process-recurring')
    ->dailyAt('00:15')
    ->timezone('America/Sao_Paulo');

Schedule::command('duofin:send-due-reminders')
    ->dailyAt('09:00')
    ->timezone('America/Sao_Paulo');
