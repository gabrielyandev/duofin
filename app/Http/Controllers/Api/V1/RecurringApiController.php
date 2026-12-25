<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RecurringTransaction;
use App\Services\CoupleNotificationService;
use App\Services\RecurringTransactionService;
use App\Support\ApiPresenter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringApiController extends Controller
{
    public function __construct(
        public RecurringTransactionService $recurringService,
        public CoupleNotificationService $notifications
    ) {}

    public function index(Request $request): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace;
        $this->recurringService->syncWorkspaceUntil($workspace, now()->endOfMonth());

        $items = RecurringTransaction::with(['category', 'account'])
            ->orderByDesc('is_active')
            ->orderBy('next_run_date')
            ->get();

        $summary = $this->recurringService->getWorkspaceSummary($workspace);

        return response()->json([
            'summary' => [
                'active_count' => $summary['active_count'],
                'monthly_expenses' => $summary['monthly_expenses'],
                'monthly_income' => $summary['monthly_income'],
                'formatted_monthly_expenses' => $summary['formatted_monthly_expenses'],
                'formatted_monthly_income' => $summary['formatted_monthly_income'],
            ],
            'data' => $items->map(fn (RecurringTransaction $r): array => ApiPresenter::recurring($r))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $workspaceId = $request->user()->current_workspace_id;

        $validated = $request->validate([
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
        ]);

        $result = $this->recurringService->createAndGenerate($request->user(), $validated);
        if (! empty($result['generated'])) {
            $this->notifications->notifyPartnerOnTransactionCreated($request->user(), $result['generated'][0]);
        }

        return response()->json([
            'message' => 'Recorrência criada.',
            'data' => ApiPresenter::recurring($result['recurring']->load(['category', 'account'])),
        ], 201);
    }

    public function update(Request $request, RecurringTransaction $recurringTransaction): JsonResponse
    {
        $workspaceId = $request->user()->current_workspace_id;
        if ($recurringTransaction->workspace_id !== $workspaceId) {
            abort(403);
        }

        $validated = $request->validate([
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
        ]);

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

        return response()->json([
            'message' => 'Recorrência atualizada.',
            'data' => ApiPresenter::recurring($recurringTransaction->fresh(['category', 'account'])),
        ]);
    }

    public function toggle(Request $request, RecurringTransaction $recurringTransaction): JsonResponse
    {
        if ($recurringTransaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $recurringTransaction->is_active = ! $recurringTransaction->is_active;
        if ($recurringTransaction->is_active && $recurringTransaction->next_run_date->lt(now()->startOfDay())) {
            $recurringTransaction->next_run_date = now()->toDateString();
        }
        $recurringTransaction->save();

        return response()->json([
            'message' => $recurringTransaction->is_active ? 'Recorrência retomada.' : 'Recorrência pausada.',
            'data' => ApiPresenter::recurring($recurringTransaction->fresh(['category', 'account'])),
        ]);
    }

    public function destroy(Request $request, RecurringTransaction $recurringTransaction): JsonResponse
    {
        if ($recurringTransaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $recurringTransaction->delete();

        return response()->json(['message' => 'Recorrência removida.']);
    }
}
