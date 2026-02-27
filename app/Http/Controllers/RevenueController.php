<?php

namespace App\Http\Controllers;

use App\Models\PostbackLog;
use App\Services\RevenueReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * RevenueController
 *
 * Role-filtered revenue summary and distribution data.
 * Admin sees all. Manager sees assigned accounts. Others see their own shares only.
 */
class RevenueController extends Controller
{
    public function __construct(private readonly RevenueReportService $reportService)
    {}

    /**
     * GET /api/v1/revenue/summary
     * Query params: start_date, end_date, account_id
     */
    public function summary(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'sometimes|date_format:Y-m-d',
            'end_date'   => 'sometimes|date_format:Y-m-d|after_or_equal:start_date',
            'account_id' => 'sometimes|integer|exists:affiliate_accounts,id',
        ]);

        $start = $request->query('start_date', now()->startOfWeek()->toDateString());
        $end   = $request->query('end_date',   now()->endOfWeek()->toDateString());

        $data = $this->reportService->getSummary(
            $start,
            $end,
            $request->user(),
            $request->integer('account_id') ?: null,
        );

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * GET /api/v1/revenue/distributions
     * Query params: start_date, end_date, account_id, page, per_page
     */
    public function distributions(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'sometimes|date_format:Y-m-d',
            'end_date'   => 'sometimes|date_format:Y-m-d|after_or_equal:start_date',
            'account_id' => 'sometimes|integer|exists:affiliate_accounts,id',
            'per_page'   => 'sometimes|integer|min:1|max:100',
        ]);

        $distributions = $this->reportService->getDistributions(
            $request->user(),
            $request->only(['start_date', 'end_date', 'account_id', 'per_page'])
        );

        return response()->json(['success' => true, 'data' => $distributions]);
    }

    /**
     * GET /api/v1/revenue/profit (Admin only — enforced at route level)
     */
    public function profit(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'sometimes|date_format:Y-m-d',
            'end_date'   => 'sometimes|date_format:Y-m-d|after_or_equal:start_date',
            'account_id' => 'sometimes|integer|exists:affiliate_accounts,id',
        ]);

        $start = $request->query('start_date', now()->startOfMonth()->toDateString());
        $end   = $request->query('end_date',   now()->endOfMonth()->toDateString());

        $data = $this->reportService->getProfit(
            $start,
            $end,
            $request->integer('account_id') ?: null,
        );

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * GET /api/v1/revenue/recent-activity  (Admin only)
     * Returns the 20 most recent postback logs.
     */
    public function recentActivity(): JsonResponse
    {
        $logs = PostbackLog::with('trackingCode.affiliateAccount')
            ->orderByDesc('received_at')
            ->limit(20)
            ->get()
            ->map(fn ($log) => [
                'id'           => $log->id,
                'received_at'  => $log->received_at,
                'code'         => $log->trackingCode?->code ?? 'N/A',
                'account_name' => $log->trackingCode?->affiliateAccount?->account_name ?? 'N/A',
                'amount'       => $log->revenue_amount,
                'currency'     => $log->currency,
                'amount_eur'   => $log->revenue_amount_eur,
                'status'       => $log->status,
                'ip_address'   => $log->ip_address,
            ]);

        return response()->json(['success' => true, 'data' => $logs]);
    }
}
