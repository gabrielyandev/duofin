<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountApiController extends Controller
{
    public function index(): JsonResponse
    {
        $accounts = Account::orderBy('name')->get();
        $totalBalance = (float) $accounts->sum('current_balance');

        return response()->json([
            'total_balance' => $totalBalance,
            'formatted_total_balance' => 'R$ '.number_format($totalBalance, 2, ',', '.'),
            'data' => $accounts->map(fn (Account $a): array => ApiPresenter::account($a))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'initial_balance' => ['required', 'numeric'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $account = Account::create([
            'workspace_id' => $request->user()->current_workspace_id,
            'name' => $validated['name'],
            'initial_balance' => (float) $validated['initial_balance'],
            'color' => $validated['color'] ?? '#2563EB',
        ]);

        return response()->json([
            'message' => 'Conta criada.',
            'data' => ApiPresenter::account($account),
        ], 201);
    }

    public function update(Request $request, Account $account): JsonResponse
    {
        if ($account->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'initial_balance' => ['required', 'numeric'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $account->update([
            'name' => $validated['name'],
            'initial_balance' => (float) $validated['initial_balance'],
            'color' => $validated['color'] ?? $account->color,
        ]);

        return response()->json([
            'message' => 'Conta atualizada.',
            'data' => ApiPresenter::account($account->fresh()),
        ]);
    }

    public function destroy(Request $request, Account $account): JsonResponse
    {
        if ($account->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        if ($account->transactions()->exists()) {
            return response()->json([
                'message' => 'Esta conta possui lançamentos vinculados e não pode ser excluída.',
            ], 422);
        }

        $account->delete();

        return response()->json(['message' => 'Conta removida.']);
    }
}
