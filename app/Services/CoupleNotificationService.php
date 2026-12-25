<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;

class CoupleNotificationService
{
    public function __construct(
        public WebPushService $webPush,
        public ExpoPushService $expoPush
    ) {}

    /**
     * Create an in-app notification and deliver it via Web Push to all subscribed devices.
     */
    public function notifyUser(
        User $user,
        string $type,
        string $title,
        string $body,
        ?string $url = '/dashboard',
        ?int $workspaceId = null,
        ?string $dedupeKey = null
    ): ?AppNotification {
        if ($dedupeKey !== null && AppNotification::where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        $notification = AppNotification::create([
            'user_id' => $user->id,
            'workspace_id' => $workspaceId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'dedupe_key' => $dedupeKey,
        ]);

        $subscriptions = $user->pushSubscriptions()->get();
        foreach ($subscriptions as $subscription) {
            $this->webPush->send($subscription, [
                'title' => $title,
                'body' => $body,
                'url' => $url ?? '/dashboard',
                'tag' => $dedupeKey ?? 'duofin-'.$notification->id,
                'icon' => '/icons/icon-192.png',
                'badge' => '/icons/icon-192.png',
            ]);
        }

        $deviceTokens = $user->deviceTokens()->get();
        if ($deviceTokens->isNotEmpty()) {
            $this->expoPush->sendToTokens($deviceTokens, $title, $body, [
                'notification_id' => $notification->id,
                'type' => $type,
                'url' => $url ?? '/dashboard',
            ]);
        }

        return $notification;
    }

    /**
     * Notify workspace partner(s) when a user creates a new transaction.
     */
    public function notifyPartnerOnTransactionCreated(
        User $actor,
        Transaction $transaction,
        bool $isInstallment = false,
        int $totalInstallments = 1
    ): void {
        $workspace = $actor->currentWorkspace;
        if (! $workspace) {
            return;
        }

        $partners = $workspace->users()->where('users.id', '!=', $actor->id)->get();
        if ($partners->isEmpty()) {
            return;
        }

        $firstName = explode(' ', trim($actor->name))[0];
        $amount = 'R$ '.number_format((float) $transaction->amount, 2, ',', '.');
        $kind = $transaction->type === 'income' ? 'uma receita' : 'uma despesa';
        $suffix = $isInstallment && $totalInstallments > 1 ? " ({$totalInstallments}x)" : '';

        $title = $transaction->type === 'income'
            ? "{$firstName} registrou uma receita"
            : "{$firstName} lançou uma despesa";

        $body = "{$firstName} lançou {$kind}: {$transaction->description} · {$amount}{$suffix}";
        $url = route('transactions.index', [
            'year' => $transaction->due_date->year,
            'month' => $transaction->due_date->month,
        ], false);

        foreach ($partners as $partner) {
            $this->notifyUser(
                user: $partner,
                type: 'partner_transaction',
                title: $title,
                body: $body,
                url: $url,
                workspaceId: $workspace->id
            );
        }
    }

    /**
     * Notify workspace partner(s) when a pending transaction is marked as paid.
     */
    public function notifyPartnerOnTransactionPaid(User $actor, Transaction $transaction): void
    {
        $workspace = $actor->currentWorkspace;
        if (! $workspace) {
            return;
        }

        $partners = $workspace->users()->where('users.id', '!=', $actor->id)->get();
        if ($partners->isEmpty()) {
            return;
        }

        $firstName = explode(' ', trim($actor->name))[0];
        $amount = 'R$ '.number_format((float) $transaction->amount, 2, ',', '.');

        $title = "{$firstName} marcou como pago";
        $body = "{$transaction->description} ({$amount}) foi quitado.";
        $url = route('transactions.index', [
            'year' => $transaction->due_date->year,
            'month' => $transaction->due_date->month,
        ], false);

        foreach ($partners as $partner) {
            $this->notifyUser(
                user: $partner,
                type: 'partner_paid',
                title: $title,
                body: $body,
                url: $url,
                workspaceId: $workspace->id
            );
        }
    }

    /**
     * Send due-today and due-tomorrow reminders for pending expenses across all workspaces.
     */
    public function sendDueReminders(): int
    {
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $sent = 0;

        $pending = Transaction::withoutGlobalScopes()
            ->where('type', 'expense')
            ->where('status', 'pending')
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $tomorrow)
            ->get();

        if ($pending->isEmpty()) {
            return 0;
        }

        $workspaces = Workspace::with('users')
            ->whereIn('id', $pending->pluck('workspace_id')->unique())
            ->get()
            ->keyBy('id');

        foreach ($pending as $tx) {
            $workspace = $workspaces->get($tx->workspace_id);
            if (! $workspace) {
                continue;
            }

            $isToday = $tx->due_date->toDateString() === $today;
            $whenLabel = $isToday ? 'hoje' : 'amanhã';
            $amount = 'R$ '.number_format((float) $tx->amount, 2, ',', '.');
            $title = $isToday ? 'Conta vence hoje' : 'Conta vence amanhã';
            $body = "{$tx->description} ({$amount}) vence {$whenLabel}.";
            $url = route('transactions.index', [
                'year' => $tx->due_date->year,
                'month' => $tx->due_date->month,
                'status' => 'pending',
            ], false);

            foreach ($workspace->users as $member) {
                $dedupeKey = sprintf('due:%d:%d:%s', $tx->id, $member->id, $today);
                $created = $this->notifyUser(
                    user: $member,
                    type: 'due_reminder',
                    title: $title,
                    body: $body,
                    url: $url,
                    workspaceId: $workspace->id,
                    dedupeKey: $dedupeKey
                );

                if ($created !== null) {
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
