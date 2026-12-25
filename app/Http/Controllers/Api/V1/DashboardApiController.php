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

        // Normalize avatar URLs in spending_by_member to absolute URLs for React Native <Image>
        $metrics['spending_by_member'] = collect($metrics['spending_by_member'])
            ->map(function (array $member): array {
                $member['avatar_url'] = ! empty($member['avatar_url']) ? url($member['avatar_url']) : null;

                return $member;
            })
            ->values()
            ->all();

        $metrics['upcoming_bills'] = $metrics['upcoming_bills']
            ->map(fn ($bill): array => ApiPresenter::transaction($bill))
            ->values()
            ->all();

        $accounts = Account::orderBy('name')->get()->map(fn (Account $a): array => ApiPresenter::account($a))->values();
        $categories = Category::orderBy('name')->get()->map(fn (Category $c): array => ApiPresenter::category($c))->values();

        return response()->json([
            'year' => $year,
            'month' => $month,
            'workspace' => ApiPresenter::workspace($workspace, $user),
            'metrics' => $metrics,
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
