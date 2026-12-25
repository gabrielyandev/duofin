<?php

namespace App\Support;

use App\Models\Account;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;

class ApiPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'first_name' => explode(' ', trim($user->name))[0] ?? $user->name,
            'email' => $user->email,
            'initials' => $user->initials,
            'avatar_url' => $user->avatar_url ? url($user->avatar_url) : null,
            'current_workspace_id' => $user->current_workspace_id,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function workspace(?Workspace $workspace, ?User $viewer = null): ?array
    {
        if (! $workspace) {
            return null;
        }

        $members = $workspace->users()->get()->map(fn (User $member): array => [
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'initials' => $member->initials,
            'avatar_url' => $member->avatar_url ? url($member->avatar_url) : null,
            'role' => $member->pivot?->role ?? 'member',
            'is_me' => $viewer !== null && $member->id === $viewer->id,
        ])->values()->all();

        return [
            'id' => $workspace->id,
            'name' => $workspace->name,
            'mode' => $workspace->mode ?? 'couple',
            'is_solo' => $workspace->isSolo(),
            'max_members' => $workspace->maxMembers(),
            'invite_code' => $workspace->invite_code,
            'members' => $members,
            'is_owner' => $viewer !== null && $viewer->isOwnerOfCurrentWorkspace(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function account(Account $account): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'initial_balance' => (float) $account->initial_balance,
            'current_balance' => (float) $account->current_balance,
            'formatted_current_balance' => $account->formatted_current_balance,
            'color' => $account->color ?? '#2563EB',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function category(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'type' => $category->type,
            'color' => $category->color ?? '#2563EB',
            'icon' => $category->icon ?? 'tag',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function transaction(Transaction $tx): array
    {
        return [
            'id' => $tx->id,
            'description' => $tx->description,
            'display_description' => $tx->display_description,
            'amount' => (float) $tx->amount,
            'formatted_amount' => $tx->formatted_amount,
            'due_date' => $tx->due_date?->toDateString(),
            'due_date_formatted' => $tx->due_date?->format('d/m/Y'),
            'paid_at' => $tx->paid_at?->toDateString(),
            'type' => $tx->type,
            'payment_method' => $tx->payment_method,
            'status' => $tx->status,
            'is_paid' => $tx->isPaid(),
            'is_installment' => $tx->isInstallment(),
            'installment_number' => $tx->installment_number,
            'total_installments' => $tx->total_installments,
            'is_recurring' => $tx->isRecurring(),
            'recurring_transaction_id' => $tx->recurring_transaction_id,
            'category_id' => $tx->category_id,
            'account_id' => $tx->account_id,
            'category' => $tx->relationLoaded('category') && $tx->category ? self::category($tx->category) : null,
            'account' => $tx->relationLoaded('account') && $tx->account ? [
                'id' => $tx->account->id,
                'name' => $tx->account->name,
                'color' => $tx->account->color ?? '#2563EB',
            ] : null,
            'user' => $tx->relationLoaded('user') && $tx->user ? [
                'id' => $tx->user->id,
                'name' => $tx->user->name,
                'initials' => $tx->user->initials,
                'avatar_url' => $tx->user->avatar_url ? url($tx->user->avatar_url) : null,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function recurring(RecurringTransaction $item): array
    {
        return [
            'id' => $item->id,
            'description' => $item->description,
            'amount' => (float) $item->amount,
            'formatted_amount' => $item->formatted_amount,
            'monthly_equivalent' => $item->monthly_equivalent,
            'type' => $item->type,
            'payment_method' => $item->payment_method,
            'frequency' => $item->frequency,
            'frequency_label' => $item->frequency_label,
            'day_of_month' => $item->day_of_month,
            'start_date' => $item->start_date?->toDateString(),
            'end_date' => $item->end_date?->toDateString(),
            'next_run_date' => $item->next_run_date?->toDateString(),
            'next_run_formatted' => $item->next_run_date?->format('d/m/Y'),
            'auto_mark_paid' => (bool) $item->auto_mark_paid,
            'is_active' => (bool) $item->is_active,
            'category_id' => $item->category_id,
            'account_id' => $item->account_id,
            'category' => $item->relationLoaded('category') && $item->category ? self::category($item->category) : null,
            'account' => $item->relationLoaded('account') && $item->account ? [
                'id' => $item->account->id,
                'name' => $item->account->name,
                'color' => $item->account->color ?? '#2563EB',
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function notification(AppNotification $item): array
    {
        return [
            'id' => $item->id,
            'type' => $item->type,
            'title' => $item->title,
            'body' => $item->body,
            'url' => $item->url ?? '/dashboard',
            'read' => $item->read_at !== null,
            'time_ago' => $item->created_at?->diffForHumans() ?? '',
            'created_at' => $item->created_at?->toIso8601String(),
        ];
    }
}
