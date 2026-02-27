<?php

namespace App\Services;

use App\Models\RevenueDistribution;
use App\Models\User;
use App\Services\CommissionRuleValidator;
use Carbon\Carbon;

/**
 * RevenueReportService
 *
 * Builds role-filtered revenue summaries for the /revenue/summary endpoint.
 * Admin sees all. Manager sees accounts they manage. Referrer/Affiliate see only their own.
 */
class RevenueReportService
{
    /**
     * Get aggregated revenue summary for a period.
     *
     * @param  string    $startDate   Y-m-d
     * @param  string    $endDate     Y-m-d
     * @param  User      $requestingUser
     * @param  int|null  $accountId   Optional filter by account (admin/manager only)
     * @return array
     */
    public function getSummary(string $startDate, string $endDate, User $requestingUser, ?int $accountId = null): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end   = Carbon::parse($endDate)->endOfDay();

        $query = RevenueDistribution::query()
            ->whereBetween('calculated_at', [$start->toDateTimeString(), $end->toDateTimeString()]);

        // Role-based filtering
        match ($requestingUser->role) {
            'admin'   => $this->applyAdminFilter($query, $accountId),
            'manager' => $this->applyManagerFilter($query, $requestingUser, $accountId),
            default   => $this->applySelfFilter($query, $requestingUser),
        };

        $distributions = $query->with('postbackLog')->get();

        return $this->aggregateSummary($distributions, $start, $end, $requestingUser->role, $accountId);
    }

    /**
     * Get paginated distributions (role-filtered).
     */
    public function getDistributions(User $requestingUser, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = RevenueDistribution::query()
            ->with(['postbackLog.trackingCode.affiliateAccount', 'payee']);

        if (!empty($filters['start_date'])) {
            $query->where('calculated_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (!empty($filters['end_date'])) {
            $query->where('calculated_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        match ($requestingUser->role) {
            'admin'   => $this->applyAdminFilter($query, $filters['account_id'] ?? null),
            'manager' => $this->applyManagerFilter($query, $requestingUser, $filters['account_id'] ?? null),
            default   => $this->applySelfFilter($query, $requestingUser),
        };

        return $query->orderByDesc('calculated_at')
            ->paginate($filters['per_page'] ?? 25);
    }

    /**
     * Get per-account net profit (admin only).
     */
    public function getProfit(string $startDate, string $endDate, ?int $accountId = null): array
    {
        $start = Carbon::parse($startDate);
        $end   = Carbon::parse($endDate);

        $accountIds = $accountId ? [$accountId] : RevenueDistribution::distinct()
            ->pluck('affiliate_account_id')
            ->toArray();

        $result = [];
        foreach ($accountIds as $id) {
            $profit           = CommissionRuleValidator::calculateAdminProfit($id, $start, $end);
            $result[] = array_merge(['affiliate_account_id' => $id], $profit);
        }

        return $result;
    }

    /**
     * Used by GenerateWeeklyReportCommand — returns a pre-aggregated dataset.
     */
    public function getSummaryForPeriod(string $startDate, string $endDate): array
    {
        $start         = Carbon::parse($startDate);
        $end           = Carbon::parse($endDate);
        $distributions = RevenueDistribution::whereBetween(
            'calculated_at',
            [$start->startOfDay()->toDateTimeString(), $end->endOfDay()->toDateTimeString()]
        )->get();

        return $this->aggregateSummary($distributions, $start, $end, 'admin', null);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function applyAdminFilter($query, ?int $accountId): void
    {
        if ($accountId) {
            $query->where('affiliate_account_id', $accountId);
        }
    }

    private function applyManagerFilter($query, User $user, ?int $accountId): void
    {
        $managedAccountIds = $user->accountUserRoles()
            ->where('role', 'manager')
            ->pluck('affiliate_account_id');

        if ($accountId && $managedAccountIds->contains($accountId)) {
            $query->where('affiliate_account_id', $accountId);
        } else {
            $query->whereIn('affiliate_account_id', $managedAccountIds);
        }
    }

    private function applySelfFilter($query, User $user): void
    {
        $query->where('payee_user_id', $user->id);
    }

    private function aggregateSummary($distributions, Carbon $start, Carbon $end, string $role, ?int $accountId): array
    {
        $grossEur       = '0.0000';
        $affiliateShare = '0.0000';
        $referrerShare  = '0.0000';
        $managerShare   = '0.0000';
        $adminProfit    = '0.0000';
        $seenPostbacks  = [];

        // Per-account buckets (admin & manager)
        $byAccountMap = [];

        foreach ($distributions as $dist) {
            $accId = $dist->affiliate_account_id;

            // Initialise per-account bucket
            if (!isset($byAccountMap[$accId])) {
                $accountName = $dist->postbackLog?->trackingCode?->affiliateAccount?->account_name
                    ?? "Account #{$accId}";
                $byAccountMap[$accId] = [
                    'account_id'       => $accId,
                    'account_name'     => $accountName,
                    'gross_eur'        => '0.0000',
                    'admin_profit_eur' => '0.0000',
                    'affiliate_eur'    => '0.0000',
                    'referrer_eur'     => '0.0000',
                    'manager_eur'      => '0.0000',
                    '_seen'            => [],
                ];
            }

            // Deduplicate gross per account per postback
            $pbKey = "{$accId}_{$dist->postback_log_id}";
            if (!in_array($pbKey, $byAccountMap[$accId]['_seen'], true)) {
                $byAccountMap[$accId]['gross_eur'] = bcadd(
                    $byAccountMap[$accId]['gross_eur'],
                    (string) $dist->gross_revenue_eur, 4
                );
                $byAccountMap[$accId]['_seen'][] = $pbKey;
            }

            // Global gross deduplicate
            if (!in_array($dist->postback_log_id, $seenPostbacks, true)) {
                $grossEur       = bcadd($grossEur, (string) $dist->gross_revenue_eur, 4);
                $seenPostbacks[] = $dist->postback_log_id;
            }

            $share = (string) $dist->share_amount_eur;
            match ($dist->payee_role) {
                'affiliate' => [
                    $affiliateShare = bcadd($affiliateShare, $share, 4),
                    $byAccountMap[$accId]['affiliate_eur'] = bcadd($byAccountMap[$accId]['affiliate_eur'], $share, 4),
                ],
                'referrer'  => [
                    $referrerShare = bcadd($referrerShare, $share, 4),
                    $byAccountMap[$accId]['referrer_eur'] = bcadd($byAccountMap[$accId]['referrer_eur'], $share, 4),
                ],
                'manager'   => [
                    $managerShare = bcadd($managerShare, $share, 4),
                    $byAccountMap[$accId]['manager_eur'] = bcadd($byAccountMap[$accId]['manager_eur'], $share, 4),
                ],
                'admin'     => [
                    $adminProfit = bcadd($adminProfit, $share, 4),
                    $byAccountMap[$accId]['admin_profit_eur'] = bcadd($byAccountMap[$accId]['admin_profit_eur'], $share, 4),
                ],
                default => null,
            };
        }

        // Remove internal tracking key
        $byAccount = array_values(array_map(function ($a) {
            unset($a['_seen']); return $a;
        }, $byAccountMap));

        $base = ['period' => ['start' => $start->toDateString(), 'end' => $end->toDateString()]];

        if ($role === 'admin') {
            return array_merge($base, [
                'total_gross_eur'           => $grossEur,
                'total_affiliate_share_eur' => $affiliateShare,
                'total_referrer_share_eur'  => $referrerShare,
                'total_manager_share_eur'   => $managerShare,
                'total_admin_profit_eur'    => $adminProfit,
                'by_account'                => $byAccount,
            ]);
        }

        if ($role === 'manager') {
            return array_merge($base, [
                'total_gross_eur'         => $grossEur,
                'total_manager_share_eur' => $managerShare,
                'my_share_eur'            => bcadd($managerShare, $adminProfit, 4),
                'by_account'              => $byAccount,
            ]);
        }

        // Affiliate / Referrer — own share only
        return array_merge($base, [
            'my_share_eur' => match ($role) {
                'referrer'  => $referrerShare,
                'affiliate' => $affiliateShare,
                default     => '0.0000',
            },
        ]);
    }
}
