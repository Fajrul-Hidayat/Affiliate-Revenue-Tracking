<?php

namespace App\Services;

use App\Models\CommissionRule;
use App\Models\RevenueDistribution;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * CommissionRuleValidator
 *
 * Database Agent — Authority on commission validation and net profit calculation.
 *
 * BUSINESS RULES ENFORCED:
 *  1. SUM(amount WHERE type='percentage') per affiliate_account MUST be ≤ 100
 *  2. Net Admin Profit = Gross EUR − SUM(all non-admin share_amount_eur)
 *     = SUM(revenue_distributions WHERE payee_role = 'admin')
 *
 * IMPORTANT: All monetary arithmetic uses bcmath for DECIMAL precision.
 *            Never use native PHP float for money calculations.
 */
class CommissionRuleValidator
{
    /**
     * Validate that adding/updating a commission rule does not push the
     * total percentage for an affiliate account above 100%.
     *
     * @param  int      $affiliateAccountId  The account to validate against
     * @param  string   $newAmount           The amount to add (as string for bcmath safety)
     * @param  string   $type                'percentage' or 'fixed'
     * @param  int|null $excludeRuleId       Exclude this rule ID (for update scenarios)
     * @return bool                          true if total ≤ 100, false if it would exceed
     */
    public static function validateTotalPercentage(
        int $affiliateAccountId,
        string $newAmount,
        string $type,
        ?int $excludeRuleId = null
    ): bool {
        // Only percentage rules are subject to the 100% cap
        if ($type !== 'percentage') {
            return true;
        }

        $query = CommissionRule::query()
            ->where('affiliate_account_id', $affiliateAccountId)
            ->where('type', 'percentage')
            ->whereNull('deleted_at');

        if ($excludeRuleId !== null) {
            $query->where('id', '!=', $excludeRuleId);
        }

        // Sum existing active percentage rules using raw SQL decimal precision
        $existingTotal = (string) ($query->sum('amount') ?? '0');

        // Add the proposed new amount using bcmath (scale = 4 to match DECIMAL(8,4))
        $proposed = bcadd($existingTotal, $newAmount, 4);

        // Must be ≤ 100.0000
        return bccomp($proposed, '100.0000', 4) <= 0;
    }

    /**
     * Calculate admin net profit for a given affiliate account within a date range.
     *
     * Formula:
     *   Admin Profit = SUM(share_amount_eur WHERE payee_role = 'admin')
     *                = Gross Revenue − SUM(non-admin shares)
     *
     * @param  int    $affiliateAccountId
     * @param  Carbon $startDate
     * @param  Carbon $endDate
     * @return array{
     *   gross_eur: string,
     *   affiliate_share_eur: string,
     *   referrer_share_eur: string,
     *   manager_share_eur: string,
     *   admin_profit_eur: string,
     *   distributions: array
     * }
     */
    public static function calculateAdminProfit(
        int $affiliateAccountId,
        Carbon $startDate,
        Carbon $endDate
    ): array {
        $distributions = RevenueDistribution::query()
            ->where('affiliate_account_id', $affiliateAccountId)
            ->whereBetween('calculated_at', [
                $startDate->startOfDay()->toDateTimeString(),
                $endDate->endOfDay()->toDateTimeString(),
            ])
            ->get();

        // Use bcmath for all aggregation — never cast to float
        $grossEur          = '0.0000';
        $affiliateShare    = '0.0000';
        $referrerShare     = '0.0000';
        $managerShare      = '0.0000';
        $adminProfit       = '0.0000';

        // Track unique postbacks so we don't double-count gross
        $countedPostbacks = [];

        foreach ($distributions as $dist) {
            // Gross is the same per postback — sum once per postback_log_id
            if (!in_array($dist->postback_log_id, $countedPostbacks, true)) {
                $grossEur = bcadd($grossEur, (string) $dist->gross_revenue_eur, 4);
                $countedPostbacks[] = $dist->postback_log_id;
            }

            $share = (string) $dist->share_amount_eur;

            match ($dist->payee_role) {
                'affiliate' => $affiliateShare = bcadd($affiliateShare, $share, 4),
                'referrer'  => $referrerShare  = bcadd($referrerShare, $share, 4),
                'manager'   => $managerShare   = bcadd($managerShare, $share, 4),
                'admin'     => $adminProfit    = bcadd($adminProfit, $share, 4),
            };
        }

        // Cross-check: admin_profit should equal gross − non-admin shares
        $nonAdminTotal = bcadd(
            bcadd($affiliateShare, $referrerShare, 4),
            $managerShare,
            4
        );
        $derivedAdminProfit = bcsub($grossEur, $nonAdminTotal, 4);

        return [
            'gross_eur'           => $grossEur,
            'affiliate_share_eur' => $affiliateShare,
            'referrer_share_eur'  => $referrerShare,
            'manager_share_eur'   => $managerShare,
            'admin_profit_eur'    => $adminProfit,       // From stored rows
            'admin_profit_derived'=> $derivedAdminProfit, // Cross-check (should match)
            'distributions'       => $distributions->toArray(),
        ];
    }

    /**
     * Get the current total percentage assigned for an affiliate account.
     * Useful for displaying remaining available % in UI.
     *
     * @param  int      $affiliateAccountId
     * @param  int|null $excludeRuleId
     * @return string   Total percentage as string (bcmath-safe)
     */
    public static function getCurrentTotalPercentage(
        int $affiliateAccountId,
        ?int $excludeRuleId = null
    ): string {
        $query = CommissionRule::query()
            ->where('affiliate_account_id', $affiliateAccountId)
            ->where('type', 'percentage')
            ->whereNull('deleted_at');

        if ($excludeRuleId !== null) {
            $query->where('id', '!=', $excludeRuleId);
        }

        return (string) ($query->sum('amount') ?? '0');
    }

    /**
     * Get remaining available percentage for an affiliate account.
     *
     * @param  int      $affiliateAccountId
     * @param  int|null $excludeRuleId
     * @return string   e.g. "30.0000" means 30% is still unassigned
     */
    public static function getRemainingPercentage(
        int $affiliateAccountId,
        ?int $excludeRuleId = null
    ): string {
        $current = self::getCurrentTotalPercentage($affiliateAccountId, $excludeRuleId);
        return bcsub('100.0000', $current, 4);
    }
}
