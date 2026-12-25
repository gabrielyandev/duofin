<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateTransactionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTransactionRequest;
use App\Models\InstallmentGroup;
use App\Models\Transaction;
use App\Services\CoupleNotificationService;
use App\Services\RecurringTransactionService;
use App\Support\ApiPresenter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class TransactionApiController extends Controller
{
    public function __construct(
        public CreateTransactionAction $createAction,
        public RecurringTransactionService $recurringService,
        public CoupleNotificationService $notifications
    ) {}

    /**
     * List filtered transactions for a given month.
     */
    public function index(Request $request): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace;

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        if ($workspace) {
            $this->recurringService->syncWorkspaceUntil($workspace, $endDate);
        }

        $query = Transaction::with(['category', 'account', 'user'])
            ->whereBetween('due_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }
        if ($request->filled('account_id')) {
            $query->where('account_id', $request->input('account_id'));
        }
        if (in_array($request->input('status'), ['paid', 'pending'], true)) {
            $query->where('status', $request->input('status'));
        }
        if (in_array($request->input('type'), ['expense', 'income'], true)) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('search')) {
            $query->where('description', 'like', '%'.$request->input('search').'%');
        }

        $items = $query->orderBy('due_date', 'desc')->orderByDesc('id')->get();

        $totalIncome = (float) $items->where('type', 'income')->where('status', 'paid')->sum('amount');
        $totalExpense = (float) $items->where('type', 'expense')->sum('amount');
        $periodBalance = $totalIncome - $totalExpense;

        return response()->json([
            'year' => $year,
            'month' => $month,
            'summary' => [
                'count' => $items->count(),
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'balance' => $periodBalance,
                'formatted_income' => 'R$ '.number_format($totalIncome, 2, ',', '.'),
                'formatted_expense' => 'R$ '.number_format($totalExpense, 2, ',', '.'),
                'formatted_balance' => 'R$ '.number_format($periodBalance, 2, ',', '.'),
            ],
            'data' => $items->map(fn (Transaction $tx): array => ApiPresenter::transaction($tx))->values(),
        ]);
    }

    /**
     * Create a single, installment, or recurring transaction with idempotency protection.
     */
    public function store(CreateTransactionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $idempotencyKey = trim((string) ($validated['idempotency_key'] ?? ''));

        if ($idempotencyKey !== '') {
            $cacheKey = sprintf('tx_idem:%d:%s', $request->user()->id, sha1($idempotencyKey));
            if (! Cache::add($cacheKey, true, now()->addSeconds(60))) {
                return response()->json(['message' => 'Lançamento já registrado.', 'duplicate' => true]);
            }
        }

        if (! empty($validated['is_recurring'])) {
            $result = $this->recurringService->createAndGenerate($request->user(), $validated);
            if (! empty($result['generated'])) {
                $this->notifications->notifyPartnerOnTransactionCreated($request->user(), $result['generated'][0]);
            }

            return response()->json([
                'message' => 'Lançamento recorrente cadastrado com sucesso.',
                'recurring' => ApiPresenter::recurring($result['recurring']->load(['category', 'account'])),
            ], 201);
        }

        $created = $this->createAction->execute($request->user(), $validated);
        if (! empty($created)) {
            $isInstallment = ! empty($validated['is_installment']);
            $this->notifications->notifyPartnerOnTransactionCreated(
                $request->user(),
                $created[0],
                $isInstallment,
                count($created)
            );
        }

        return response()->json([
            'message' => 'Lançamento salvo com sucesso.',
            'created_count' => count($created),
            'transaction' => ! empty($created) ? ApiPresenter::transaction($created[0]->load(['category', 'account', 'user'])) : null,
        ], 201);
    }

    /**
     * Update an existing transaction.
     */
    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $workspaceId = $request->user()->current_workspace_id;
        if ($transaction->workspace_id !== $workspaceId) {
            abort(403);
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'due_date' => ['required', 'date'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('workspace_id', $workspaceId)],
            'account_id' => ['required', Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId)],
            'status' => ['required', 'in:paid,pending'],
            'type' => ['nullable', 'in:expense,income'],
            'payment_method' => ['nullable', 'in:cash,credit_card,pix,debit'],
        ]);

        $paidAt = $validated['status'] === 'paid' ? ($transaction->paid_at ?? now()->toDateString()) : null;

        $transaction->update([
            'description' => $validated['description'],
            'amount' => (float) $validated['amount'],
            'due_date' => $validated['due_date'],
            'category_id' => $validated['category_id'],
            'account_id' => $validated['account_id'],
            'status' => $validated['status'],
            'paid_at' => $paidAt,
            'type' => $validated['type'] ?? $transaction->type,
            'payment_method' => $validated['payment_method'] ?? $transaction->payment_method,
        ]);

        return response()->json([
            'message' => 'Lançamento atualizado.',
            'transaction' => ApiPresenter::transaction($transaction->fresh(['category', 'account', 'user'])),
        ]);
    }

    /**
     * Toggle paid/pending status of a transaction.
     */
    public function updateStatus(Request $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        if ($transaction->status === 'paid') {
            $transaction->status = 'pending';
            $transaction->paid_at = null;
            $message = 'Marcado como pendente.';
        } else {
            $transaction->status = 'paid';
            $transaction->paid_at = now()->toDateString();
            $message = 'Marcado como pago.';
        }

        $transaction->save();

        if ($transaction->status === 'paid') {
            $this->notifications->notifyPartnerOnTransactionPaid($request->user(), $transaction);
        }

        return response()->json([
            'message' => $message,
            'transaction' => ApiPresenter::transaction($transaction->fresh(['category', 'account', 'user'])),
        ]);
    }

    /**
     * Delete a transaction (or entire installment group when delete_scope=all).
     */
    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        if ($request->input('delete_scope') === 'all' && $transaction->installment_group_id) {
            InstallmentGroup::where('id', $transaction->installment_group_id)
                ->where('workspace_id', $transaction->workspace_id)
                ->delete();

            return response()->json(['message' => 'Todas as parcelas foram removidas.']);
        }

        $transaction->delete();

        return response()->json(['message' => 'Lançamento removido.']);
    }
}
