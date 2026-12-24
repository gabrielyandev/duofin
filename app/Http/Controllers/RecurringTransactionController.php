<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Services\CoupleNotificationService;
use App\Services\RecurringTransactionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringTransactionController extends Controller
{
    public function __construct(
        public RecurringTransactionService $recurringService,
        public CoupleNotificationService $notifications
    ) {}

    /**
     * List all recurring purchases and fixed income rules for the active workspace.
     */
    public function index(Request $request): View
    {
        $workspace = $request->user()->currentWorkspace;
        $this->recurringService->syncWorkspaceUntil($workspace, now()->endOfMonth());

        $recurringItems = RecurringTransaction::with(['category', 'account', 'user'])
            ->orderByDesc('is_active')
            ->orderBy('next_run_date')
            ->get();

        $summary = $this->recurringService->getWorkspaceSummary($workspace);
        $categories = Category::orderBy('name')->get();
        $accounts = Account::orderBy('name')->get();

        return view('recurring.index', [
            'recurringItems' => $recurringItems,
            'summary' => $summary,
            'categories' => $categories,
            'accounts' => $accounts,
        ]);
    }

    /**
     * Store a new recurring purchase/income rule and materialize its initial occurrence.
     */
    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $request->user()->current_workspace_id;

        $normalized = $this->normalizeAmount($request);
        $validated = validator($normalized, [
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'type' => ['required', 'in:expense,income'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('workspace_id', $workspaceId)],
            'account_id' => ['required', Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId)],
            'payment_method' => ['required', 'in:cash,credit_card,pix,debit'],
            'frequency' => ['required', 'in:monthly,weekly,yearly'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'auto_mark_paid' => ['nullable', 'boolean'],
        ])->validate();

        $result = $this->recurringService->createAndGenerate($request->user(), $validated);

        if (! empty($result['generated'])) {
            $this->notifications->notifyPartnerOnTransactionCreated(
                $request->user(),
                $result['generated'][0]
            );
        }

        return redirect()->route('recurring.index')->with('success', 'Lançamento recorrente cadastrado com sucesso.');
    }

    /**
     * Update an existing recurring rule (affects future occurrences).
     */
    public function update(Request $request, RecurringTransaction $recurringTransaction): RedirectResponse
    {
        $workspaceId = $request->user()->current_workspace_id;
        if ($recurringTransaction->workspace_id !== $workspaceId) {
            abort(403);
        }

        $normalized = $this->normalizeAmount($request);
        $validated = validator($normalized, [
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'type' => ['required', 'in:expense,income'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('workspace_id', $workspaceId)],
            'account_id' => ['required', Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId)],
            'payment_method' => ['required', 'in:cash,credit_card,pix,debit'],
            'frequency' => ['required', 'in:monthly,weekly,yearly'],
            'next_run_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:next_run_date'],
            'auto_mark_paid' => ['nullable', 'boolean'],
        ])->validate();

        $nextRun = Carbon::parse($validated['next_run_date']);

        $recurringTransaction->update([
            'description' => $validated['description'],
            'amount' => (float) $validated['amount'],
            'type' => $validated['type'],
            'category_id' => $validated['category_id'],
            'account_id' => $validated['account_id'],
            'payment_method' => $validated['payment_method'],
            'frequency' => $validated['frequency'],
            'day_of_month' => $nextRun->day,
            'next_run_date' => $nextRun->toDateString(),
            'end_date' => $validated['end_date'] ?? null,
            'auto_mark_paid' => filter_var($validated['auto_mark_paid'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        return redirect()->route('recurring.index')->with('success', 'Recorrência atualizada para os próximos lançamentos.');
    }

    /**
     * Pause or resume a recurring rule.
     */
    public function toggle(Request $request, RecurringTransaction $recurringTransaction): RedirectResponse
    {
        if ($recurringTransaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $recurringTransaction->is_active = ! $recurringTransaction->is_active;
        if ($recurringTransaction->is_active && $recurringTransaction->next_run_date->lt(now()->startOfDay())) {
            $recurringTransaction->next_run_date = now()->toDateString();
        }
        $recurringTransaction->save();

        $message = $recurringTransaction->is_active
            ? 'Recorrência retomada com sucesso.'
            : 'Recorrência pausada. Nenhum novo lançamento será gerado.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Delete a recurring rule while preserving already-generated historical transactions.
     */
    public function destroy(Request $request, RecurringTransaction $recurringTransaction): RedirectResponse
    {
        if ($recurringTransaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $recurringTransaction->delete();

        return redirect()->route('recurring.index')->with('success', 'Recorrência removida. Os lançamentos já registrados foram preservados.');
    }

    /**
     * Normalize BRL currency strings before validation.
     *
     * @return array<string, mixed>
     */
    private function normalizeAmount(Request $request): array
    {
        $data = $request->all();

        if (isset($data['amount'])) {
            $amount = str_replace(['R$', ' '], '', (string) $data['amount']);
            if (str_contains($amount, ',') && str_contains($amount, '.')) {
                $amount = str_replace('.', '', $amount);
                $amount = str_replace(',', '.', $amount);
            } elseif (str_contains($amount, ',')) {
                $amount = str_replace(',', '.', $amount);
            }
            $data['amount'] = $amount;
        }

        return $data;
    }
}
