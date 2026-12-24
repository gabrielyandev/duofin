<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Services\RecurringTransactionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringTransactionTest extends TestCase
{
    use RefreshDatabase;

    private function createWorkspaceContext(string $mode = 'solo'): array
    {
        $workspace = Workspace::create([
            'name' => 'Workspace Teste',
            'invite_code' => strtoupper(substr(md5((string) microtime(true)), 0, 8)),
            'mode' => $mode,
        ]);

        $user = User::factory()->create([
            'current_workspace_id' => $workspace->id,
        ]);
        $workspace->users()->attach($user->id, ['role' => 'owner']);

        $category = Category::create([
            'workspace_id' => $workspace->id,
            'name' => 'Assinaturas',
            'type' => 'expense',
            'color' => '#2563EB',
            'icon' => 'tv',
        ]);

        $account = Account::create([
            'workspace_id' => $workspace->id,
            'name' => 'Nubank',
            'initial_balance' => 1000,
        ]);

        return [$workspace, $user, $category, $account];
    }

    public function test_user_can_create_recurring_purchase_from_transaction_modal_and_future_months_materialize_idempotently(): void
    {
        [$workspace, $user, $category, $account] = $this->createWorkspaceContext('solo');

        $startDate = now()->startOfMonth()->addDays(4);

        $this->actingAs($user)
            ->post(route('transactions.store'), [
                'description' => 'Netflix 4K',
                'amount' => '59.90',
                'due_date' => $startDate->toDateString(),
                'category_id' => $category->id,
                'account_id' => $account->id,
                'type' => 'expense',
                'payment_method' => 'credit_card',
                'status' => 'paid',
                'is_recurring' => '1',
                'frequency' => 'monthly',
                'auto_mark_paid' => '1',
                'idempotency_key' => 'idem-netflix-001',
            ])
            ->assertRedirect();

        $this->assertSame(1, RecurringTransaction::withoutGlobalScopes()->count());
        $this->assertSame(1, Transaction::withoutGlobalScopes()->count());

        // Duplicate submission with the same idempotency_key must not create a second rule/transaction
        $this->actingAs($user)
            ->post(route('transactions.store'), [
                'description' => 'Netflix 4K',
                'amount' => '59.90',
                'due_date' => $startDate->toDateString(),
                'category_id' => $category->id,
                'account_id' => $account->id,
                'type' => 'expense',
                'payment_method' => 'credit_card',
                'status' => 'paid',
                'is_recurring' => '1',
                'frequency' => 'monthly',
                'idempotency_key' => 'idem-netflix-001',
            ])
            ->assertRedirect();

        $this->assertSame(1, RecurringTransaction::withoutGlobalScopes()->count());

        // Viewing next month's statement automatically generates next month's occurrence once
        $nextMonth = now()->addMonthNoOverflow();
        $this->actingAs($user)
            ->get(route('transactions.index', ['year' => $nextMonth->year, 'month' => $nextMonth->month]))
            ->assertOk()
            ->assertSee('Netflix 4K')
            ->assertSee('Fixo');

        $this->assertSame(2, Transaction::withoutGlobalScopes()->count());

        // Reloading next month must remain idempotent
        $this->actingAs($user)
            ->get(route('transactions.index', ['year' => $nextMonth->year, 'month' => $nextMonth->month]))
            ->assertOk();

        $this->assertSame(2, Transaction::withoutGlobalScopes()->count());
    }

    public function test_pause_update_and_delete_recurring_rule_preserves_past_transactions(): void
    {
        [$workspace, $user, $category, $account] = $this->createWorkspaceContext('solo');

        $this->actingAs($user)
            ->post(route('recurring.store'), [
                'description' => 'Academia Smart',
                'amount' => '129,90',
                'type' => 'expense',
                'category_id' => $category->id,
                'account_id' => $account->id,
                'payment_method' => 'credit_card',
                'frequency' => 'monthly',
                'start_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('recurring.index'));

        $rule = RecurringTransaction::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(1, Transaction::withoutGlobalScopes()->where('recurring_transaction_id', $rule->id)->count());

        // Pause rule
        $this->actingAs($user)
            ->patch(route('recurring.toggle', $rule))
            ->assertRedirect();

        $this->assertFalse($rule->fresh()->is_active);

        // Update rule
        $this->actingAs($user)
            ->put(route('recurring.update', $rule), [
                'description' => 'Academia Plano Black',
                'amount' => '149.90',
                'type' => 'expense',
                'category_id' => $category->id,
                'account_id' => $account->id,
                'payment_method' => 'credit_card',
                'frequency' => 'monthly',
                'next_run_date' => now()->addMonthNoOverflow()->toDateString(),
            ])
            ->assertRedirect(route('recurring.index'));

        $this->assertSame('Academia Plano Black', $rule->fresh()->description);

        // Delete rule -> past transactions remain intact with null recurring_transaction_id
        $this->actingAs($user)
            ->delete(route('recurring.destroy', $rule))
            ->assertRedirect(route('recurring.index'));

        $this->assertDatabaseMissing('recurring_transactions', ['id' => $rule->id]);
        $this->assertSame(1, Transaction::withoutGlobalScopes()->count());
        $this->assertNull(Transaction::withoutGlobalScopes()->first()->recurring_transaction_id);
    }

    public function test_advance_date_preserves_end_of_month_anchor_across_february(): void
    {
        $service = app(RecurringTransactionService::class);

        $jan31 = Carbon::create(2026, 1, 31);
        $feb = $service->advanceDate($jan31, 'monthly', 31);
        $mar = $service->advanceDate($feb, 'monthly', 31);

        $this->assertSame('2026-02-28', $feb->toDateString());
        $this->assertSame('2026-03-31', $mar->toDateString());
    }

    public function test_process_recurring_artisan_command_runs_successfully(): void
    {
        [$workspace, $user, $category, $account] = $this->createWorkspaceContext('solo');

        RecurringTransaction::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'category_id' => $category->id,
            'account_id' => $account->id,
            'description' => 'Internet Fibra',
            'amount' => 119.90,
            'type' => 'expense',
            'payment_method' => 'pix',
            'frequency' => 'monthly',
            'day_of_month' => now()->day,
            'start_date' => now()->toDateString(),
            'next_run_date' => now()->toDateString(),
            'auto_mark_paid' => false,
            'is_active' => true,
        ]);

        $this->artisan('duofin:process-recurring')->assertSuccessful();
        $this->assertSame(1, Transaction::withoutGlobalScopes()->count());

        // Second run same day is idempotent
        $this->artisan('duofin:process-recurring')->assertSuccessful();
        $this->assertSame(1, Transaction::withoutGlobalScopes()->count());
    }
}
