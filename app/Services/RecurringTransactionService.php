<?php

namespace App\Services;

use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecurringTransactionService
{
    /**
     * Create a recurring rule and immediately generate its initial due occurrence(s).
     *
     * @param  array<string, mixed>  $data
     * @return array{recurring: RecurringTransaction, generated: array<int, Transaction>}
     */
    public function createAndGenerate(User $user, array $data): array
    {
        $workspaceId = $user->current_workspace_id;
        if (! $workspaceId) {
            throw new InvalidArgumentException('O usuário não possui um workspace ativo selecionado.');
        }

        $startDate = Carbon::parse($data['due_date'] ?? $data['start_date'])->startOfDay();
        $endDate = ! empty($data['end_date']) ? Carbon::parse($data['end_date'])->startOfDay() : null;
        $frequency = in_array($data['frequency'] ?? 'monthly', ['monthly', 'weekly', 'yearly'], true)
            ? (string) ($data['frequency'] ?? 'monthly')
            : 'monthly';
        $amount = (float) str_replace(',', '.', (string) $data['amount']);
        $autoMarkPaid = filter_var($data['auto_mark_paid'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $initialStatus = $data['status'] ?? ($autoMarkPaid ? 'paid' : 'pending');

        return DB::transaction(function () use (
            $user,
            $workspaceId,
            $data,
            $startDate,
            $endDate,
            $frequency,
            $amount,
            $autoMarkPaid,
            $initialStatus
        ): array {
            $recurring = RecurringTransaction::create([
                'workspace_id' => $workspaceId,
                'user_id' => $user->id,
                'category_id' => $data['category_id'],
                'account_id' => $data['account_id'],
                'description' => $data['description'],
                'amount' => $amount,
                'type' => $data['type'] ?? 'expense',
                'payment_method' => $data['payment_method'] ?? 'pix',
                'frequency' => $frequency,
                'day_of_month' => $startDate->day,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate?->toDateString(),
                'next_run_date' => $startDate->toDateString(),
                'auto_mark_paid' => $autoMarkPaid,
                'is_active' => true,
            ]);

            // Materialize through the later of start_date's month end or current month end
            $horizon = now()->endOfMonth()->max($startDate->copy()->endOfMonth());
            $generated = $this->materializeRuleUntil($recurring, $horizon, $initialStatus);

            return [
                'recurring' => $recurring->fresh(),
                'generated' => $generated,
            ];
        });
    }

    /**
     * Synchronize all active recurring rules for a workspace up to a safe horizon date.
     */
    public function syncWorkspaceUntil(Workspace $workspace, Carbon $requestedDate): int
    {
        $maxHorizon = now()->addMonthsNoOverflow(6)->endOfMonth();
        $horizon = $requestedDate->copy()->endOfMonth()->min($maxHorizon);

        $rules = RecurringTransaction::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->where('is_active', true)
            ->whereDate('next_run_date', '<=', $horizon->toDateString())
            ->get();

        $totalCreated = 0;

        foreach ($rules as $rule) {
            $generated = $this->materializeRuleUntil($rule, $horizon);
            $totalCreated += count($generated);
        }

        return $totalCreated;
    }

    /**
     * Process all active recurring rules across all workspaces up to end of current month.
     */
    public function syncAllWorkspaces(): int
    {
        $horizon = now()->endOfMonth();
        $totalCreated = 0;

        $rules = RecurringTransaction::withoutGlobalScopes()
            ->where('is_active', true)
            ->whereDate('next_run_date', '<=', $horizon->toDateString())
            ->get();

        foreach ($rules as $rule) {
            $totalCreated += count($this->materializeRuleUntil($rule, $horizon));
        }

        return $totalCreated;
    }

    /**
     * Summarize active recurring rules for Dashboard & Recurring overview cards.
     *
     * @return array{active_count: int, monthly_expenses: float, monthly_income: float, formatted_monthly_expenses: string, formatted_monthly_income: string, items: Collection<int, RecurringTransaction>}
     */
    public function getWorkspaceSummary(Workspace $workspace): array
    {
        $activeRules = RecurringTransaction::withoutGlobalScopes()
            ->with(['category', 'account'])
            ->where('workspace_id', $workspace->id)
            ->where('is_active', true)
            ->orderBy('next_run_date')
            ->get();

        $monthlyExpenses = round(
            (float) $activeRules->where('type', 'expense')->sum(fn (RecurringTransaction $r): float => $r->monthly_equivalent),
            2
        );

        $monthlyIncome = round(
            (float) $activeRules->where('type', 'income')->sum(fn (RecurringTransaction $r): float => $r->monthly_equivalent),
            2
        );

        return [
            'active_count' => $activeRules->count(),
            'monthly_expenses' => $monthlyExpenses,
            'monthly_income' => $monthlyIncome,
            'formatted_monthly_expenses' => 'R$ '.number_format($monthlyExpenses, 2, ',', '.'),
            'formatted_monthly_income' => 'R$ '.number_format($monthlyIncome, 2, ',', '.'),
            'items' => $activeRules->take(5),
        ];
    }

    /**
     * Advance a recurring date while preserving the anchor day across shorter months (e.g. day 31 -> Feb 28 -> Mar 31).
     */
    public function advanceDate(Carbon $current, string $frequency, ?int $anchorDay = null): Carbon
    {
        $next = $current->copy()->startOfDay();

        if ($frequency === 'weekly') {
            return $next->addWeek();
        }

        if ($frequency === 'yearly') {
            $targetYear = $next->year + 1;
            $targetMonth = $next->month;
            $day = min($anchorDay ?? $next->day, Carbon::create($targetYear, $targetMonth, 1)->daysInMonth);

            return Carbon::create($targetYear, $targetMonth, $day)->startOfDay();
        }

        // Default: monthly
        $nextMonth = $next->copy()->day(1)->addMonth();
        $day = min($anchorDay ?? $next->day, $nextMonth->daysInMonth);

        return $nextMonth->day($day)->startOfDay();
    }

    /**
     * Materialize occurrences for a single recurring rule up to $horizon, idempotently.
     *
     * @return array<int, Transaction>
     */
    private function materializeRuleUntil(
        RecurringTransaction $rule,
        Carbon $horizon,
        ?string $firstStatusOverride = null
    ): array {
        if (! $rule->is_active) {
            return [];
        }

        $created = [];
        $cursor = $rule->next_run_date->copy()->startOfDay();
        $endDate = $rule->end_date?->copy()->startOfDay();
        $safetyCounter = 0;

        while ($cursor->lte($horizon) && $safetyCounter < 24) {
            $safetyCounter++;

            if ($endDate !== null && $cursor->gt($endDate)) {
                $rule->is_active = false;
                break;
            }

            $alreadyExists = Transaction::withoutGlobalScopes()
                ->where('recurring_transaction_id', $rule->id)
                ->whereDate('due_date', $cursor->toDateString())
                ->exists();

            if (! $alreadyExists) {
                $isFirstOccurrence = $firstStatusOverride !== null && count($created) === 0;
                $status = $isFirstOccurrence
                    ? $firstStatusOverride
                    : ($rule->auto_mark_paid && $cursor->lte(now()->endOfDay()) ? 'paid' : 'pending');

                $created[] = Transaction::create([
                    'workspace_id' => $rule->workspace_id,
                    'user_id' => $rule->user_id,
                    'category_id' => $rule->category_id,
                    'account_id' => $rule->account_id,
                    'installment_group_id' => null,
                    'recurring_transaction_id' => $rule->id,
                    'description' => $rule->description,
                    'amount' => $rule->amount,
                    'due_date' => $cursor->toDateString(),
                    'paid_at' => $status === 'paid' ? $cursor->toDateString() : null,
                    'type' => $rule->type,
                    'payment_method' => $rule->payment_method,
                    'status' => $status,
                    'installment_number' => null,
                    'total_installments' => null,
                ]);
            }

            $cursor = $this->advanceDate($cursor, $rule->frequency, $rule->day_of_month);

            if ($endDate !== null && $cursor->gt($endDate)) {
                $rule->is_active = false;
                break;
            }
        }

        $rule->next_run_date = $cursor->toDateString();
        $rule->save();

        return $created;
    }
}
