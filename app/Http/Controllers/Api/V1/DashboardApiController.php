<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Category;
use App\Services\DashboardMetricsService;
use App\Services\RecurringTransactionService;
use App\Support\ApiPresenter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    public function __construct(
        public DashboardMetricsService $metricsService,
        public RecurringTransactionService $recurringService
    ) {}

    /**
     * Return full financial overview metrics for the mobile Dashboard screen.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $this->recurringService->syncWorkspaceUntil($workspace, Carbon::create($year, $month, 1)->endOfMonth());

        $metrics = $this->metricsService->getMetrics($workspace, $year, $month);
        $recurringSummary = $this->recurringService->getWorkspaceSummary($workspace);

        // Normalize category breakdown to match the mobile contract (spending_by_category)
        $spendingByCategory = collect($metrics['category_expenses'] ?? [])
            ->map(function (array $cat): array {
                return [
                    'id' => $cat['id'] ?? null,
                    'name' => $cat['name'] ?? 'Sem categoria',
                    'color' => $cat['color'] ?? '#64748b',
                    'icon' => $cat['icon'] ?? 'tag',
                    'total' => (float) ($cat['total'] ?? 0),
                    'percentage' => (float) ($cat['percentage'] ?? 0),
                    'formatted_total' => $cat['formatted_total'] ?? 'R$ 0,00',
                ];
            })
            ->values()
            ->all();

        // Normalize member IDs and absolute avatar URLs for React Native <Image>
        $spendingByMember = collect($metrics['spending_by_member'] ?? [])
            ->map(function (array $member): array {
                $memberId = $member['user_id'] ?? $member['id'] ?? null;

                return [
                    'id' => $memberId,
                    'user_id' => $memberId,
                    'name' => $member['name'] ?? '',
                    'initials' => $member['initials'] ?? 'DF',
                    'avatar_url' => ! empty($member['avatar_url']) ? url($member['avatar_url']) : null,
                    'role' => $member['role'] ?? 'partner',
                    'total' => (float) ($member['total'] ?? 0),
                    'formatted_total' => $member['formatted_total'] ?? 'R$ 0,00',
                    'percentage' => (float) ($member['percentage'] ?? 0),
                ];
            })
            ->values()
            ->all();

        $upcomingBills = collect($metrics['upcoming_bills'] ?? [])
            ->map(fn ($bill): array => ApiPresenter::transaction($bill))
            ->values()
            ->all();

        $normalizedMetrics = [
            'year' => $metrics['year'],
            'month' => $metrics['month'],
            'month_label' => $metrics['month_label'],
            'account_balance' => (float) ($metrics['total_account_balance'] ?? 0),
            'total_account_balance' => (float) ($metrics['total_account_balance'] ?? 0),
            'formatted_account_balance' => $metrics['formatted_account_balance'],
            'month_income_paid' => (float) ($metrics['month_income_paid'] ?? 0),
            'formatted_month_income_paid' => $metrics['formatted_month_income_paid'],
            'month_expenses' => (float) ($metrics['month_expenses'] ?? 0),
            'formatted_month_expenses' => $metrics['formatted_month_expenses'],
            'month_expenses_paid' => (float) ($metrics['month_expenses_paid'] ?? 0),
            'formatted_month_expenses_paid' => $metrics['formatted_month_expenses_paid'],
            'month_expenses_pending' => (float) ($metrics['month_expenses_pending'] ?? 0),
            'formatted_month_expenses_pending' => $metrics['formatted_month_expenses_pending'],
            'month_net_balance' => (float) ($metrics['month_net_balance'] ?? 0),
            'formatted_month_net_balance' => $metrics['formatted_month_net_balance'],
            'projections' => $metrics['projections'] ?? [],
            'spending_by_category' => $spendingByCategory,
            'category_expenses' => $spendingByCategory,
            'spending_by_member' => $spendingByMember,
            'upcoming_bills' => $upcomingBills,
        ];

        $accounts = Account::orderBy('name')->get()->map(fn (Account $a): array => ApiPresenter::account($a))->values();
        $categories = Category::orderBy('name')->get()->map(fn (Category $c): array => ApiPresenter::category($c))->values();

        return response()->json([
            'year' => $year,
            'month' => $month,
            'workspace' => ApiPresenter::workspace($workspace, $user),
            'metrics' => $normalizedMetrics,
            'recurring_summary' => [
                'active_count' => $recurringSummary['active_count'],
                'monthly_expenses' => $recurringSummary['monthly_expenses'],
                'monthly_income' => $recurringSummary['monthly_income'],
                'formatted_monthly_expenses' => $recurringSummary['formatted_monthly_expenses'],
                'formatted_monthly_income' => $recurringSummary['formatted_monthly_income'],
                'items' => $recurringSummary['items']->map(fn ($r): array => ApiPresenter::recurring($r))->values(),
            ],
            'accounts' => $accounts,
            'categories' => $categories,
            'unread_notifications' => $user->appNotifications()->whereNull('read_at')->count(),
        ]);
    }
}
