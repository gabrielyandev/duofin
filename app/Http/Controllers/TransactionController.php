<?php

namespace App\Http\Controllers;

use App\Actions\CreateTransactionAction;
use App\Http\Requests\CreateTransactionRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\InstallmentGroup;
use App\Models\Transaction;
use App\Services\CoupleNotificationService;
use App\Services\RecurringTransactionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Display a listing of transactions with filters.
     */
    public function index(Request $request, RecurringTransactionService $recurringService): View
    {
        $workspace = $request->user()->currentWorkspace;

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $categoryId = $request->input('category_id');
        $accountId = $request->input('account_id');
        $status = $request->input('status');
        $type = $request->input('type');
        $search = $request->input('search');

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        if ($workspace) {
            $recurringService->syncWorkspaceUntil($workspace, $endDate);
        }

        $query = Transaction::with(['category', 'account', 'user'])
            ->whereBetween('due_date', [$startDate->toDateString(), $endDate->toDateString()]);

        if (! empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        if (! empty($accountId)) {
            $query->where('account_id', $accountId);
        }

        if (! empty($status) && in_array($status, ['paid', 'pending'])) {
            $query->where('status', $status);
        }

        if (! empty($type) && in_array($type, ['expense', 'income'])) {
            $query->where('type', $type);
        }

        if (! empty($search)) {
            $query->where('description', 'like', '%'.$search.'%');
        }

        $transactions = $query->orderBy('due_date', 'desc')->paginate(20)->withQueryString();

        $categories = Category::orderBy('name')->get();
        $accounts = Account::orderBy('name')->get();

        return view('transactions.index', [
            'transactions' => $transactions,
            'categories' => $categories,
            'accounts' => $accounts,
            'year' => $year,
            'month' => $month,
            'selectedCategoryId' => $categoryId,
            'selectedAccountId' => $accountId,
            'selectedStatus' => $status,
            'selectedType' => $type,
            'search' => $search,
        ]);
    }

    /**
     * Store a newly created transaction (single, installment, or recurring) with idempotency protection.
     */
    public function store(
        CreateTransactionRequest $request,
        CreateTransactionAction $action,
        RecurringTransactionService $recurringService,
        CoupleNotificationService $notifications
    ): RedirectResponse {
        $validated = $request->validated();
        $idempotencyKey = trim((string) ($validated['idempotency_key'] ?? ''));

        if ($idempotencyKey !== '') {
            $cacheKey = sprintf('tx_idem:%d:%s', $request->user()->id, sha1($idempotencyKey));
            if (! Cache::add($cacheKey, true, now()->addSeconds(60))) {
                return redirect()->back()->with('success', 'Lançamento já registrado.');
            }
        }

        if (! empty($validated['is_recurring'])) {
            $result = $recurringService->createAndGenerate($request->user(), $validated);
            if (! empty($result['generated'])) {
                $notifications->notifyPartnerOnTransactionCreated($request->user(), $result['generated'][0]);
            }

            return redirect()->back()->with('success', 'Lançamento recorrente cadastrado e agendado com sucesso.');
        }

        $created = $action->execute($request->user(), $validated);

        if (! empty($created)) {
            $isInstallment = ! empty($validated['is_installment']) && filter_var($validated['is_installment'], FILTER_VALIDATE_BOOLEAN);
            $totalInstallments = count($created);

            $notifications->notifyPartnerOnTransactionCreated(
                $request->user(),
                $created[0],
                $isInstallment,
                $totalInstallments
            );
        }

        return redirect()->back()->with('success', 'Transação cadastrada com sucesso.');
    }

    /**
     * Update the specified transaction in storage.
     */
    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'due_date' => ['required', 'date'],
            'category_id' => ['required', 'exists:categories,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'status' => ['required', 'in:paid,pending'],
            'type' => ['nullable', 'in:expense,income'],
            'payment_method' => ['nullable', 'string', 'max:50'],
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

        return redirect()->back()->with('success', 'Transação atualizada com sucesso.');
    }

    /**
     * Toggle the status between 'paid' and 'pending'.
     */
    public function updateStatus(
        Request $request,
        Transaction $transaction,
        CoupleNotificationService $notifications
    ): RedirectResponse|JsonResponse {
        // Workspace check
        if ($transaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        if ($transaction->status === 'paid') {
            $transaction->status = 'pending';
            $transaction->paid_at = null;
            $message = 'Transação marcada como pendente.';
        } else {
            $transaction->status = 'paid';
            $transaction->paid_at = now()->toDateString();
            $message = 'Transação marcada como paga.';
        }

        $transaction->save();

        if ($transaction->status === 'paid') {
            $notifications->notifyPartnerOnTransactionPaid($request->user(), $transaction);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $transaction->status,
                'paid_at' => $transaction->paid_at?->format('d/m/Y'),
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $deleteScope = $request->input('delete_scope', 'only_this');

        if ($deleteScope === 'all_future' && $transaction->installment_group_id && $transaction->installment_number) {
            $groupId = $transaction->installment_group_id;
            $installmentNumber = $transaction->installment_number;

            Transaction::where('installment_group_id', $groupId)
                ->where('installment_number', '>=', $installmentNumber)
                ->delete();

            // If no more transactions exist in the installment group, remove the group
            $remaining = Transaction::where('installment_group_id', $groupId)->count();
            if ($remaining === 0) {
                InstallmentGroup::where('id', $groupId)->delete();
            }

            return redirect()->back()->with('success', 'Parcela e parcelas futuras excluídas com sucesso.');
        }

        $groupId = $transaction->installment_group_id;
        $transaction->delete();

        if ($groupId) {
            $remaining = Transaction::where('installment_group_id', $groupId)->count();
            if ($remaining === 0) {
                InstallmentGroup::where('id', $groupId)->delete();
            }
        }

        return redirect()->back()->with('success', 'Transação excluída com sucesso.');
    }
}
