<?php

namespace App\Services;

use App\Mail\RevenueReceivedMail;
use App\Models\CommissionRule;
use App\Models\PostbackLog;
use App\Models\RevenueDistribution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * RevenueDistributionService
 *
 * Core business logic for distributing revenue after a valid postback is received.
 *
 * RULES:
 *  - All arithmetic uses bcmath (DECIMAL precision, scale=4)
 *  - Commission rules are applied in priority order
 *  - Remainder (if total < 100%) is assigned to the first admin user
 *  - On completion, PostbackLog.is_processed is set to true
 *  - Uses a DB transaction to ensure atomicity
 */
class RevenueDistributionService
{
    /**
     * Distribute revenue for a given postback log entry.
     *
     * @param  int $postbackLogId       ID of the PostbackLog to process
     * @param  int $affiliateAccountId  ID of the affiliate account linked to the tracking code
     * @throws \RuntimeException if postback is already processed or has no EUR amount
     */
    public function distribute(int $postbackLogId, int $affiliateAccountId): void
    {
        DB::transaction(function () use ($postbackLogId, $affiliateAccountId) {
            $log = PostbackLog::lockForUpdate()->findOrFail($postbackLogId);

            // Idempotency guard — don't double-process
            if ($log->is_processed) {
                Log::warning("RevenueDistributionService: postback {$postbackLogId} already processed.");
                return;
            }

            if (is_null($log->revenue_amount_eur)) {
                throw new \RuntimeException("PostbackLog {$postbackLogId} has no EUR amount.");
            }

            $grossEur = (string) $log->revenue_amount_eur;

            // Load commission rules ordered by priority
            $rules = CommissionRule::forAccount($affiliateAccountId)
                ->whereNull('deleted_at')
                ->get();

            $distributions  = [];
            $totalAssigned  = '0.0000';

            foreach ($rules as $rule) {
                $shareEur     = '0.0000';
                $sharePercent = '0.0000';

                if ($rule->type === 'percentage') {
                    // percentage: share = gross × (amount / 100)
                    $shareEur     = bcmul($grossEur, bcdiv((string) $rule->amount, '100', 6), 4);
                    $sharePercent = (string) $rule->amount;
                } else {
                    // fixed: share = rule->amount (EUR)
                    $shareEur = (string) $rule->amount;
                    // derive %  for record-keeping (avoid division by zero)
                    $sharePercent = (bccomp($grossEur, '0', 4) > 0)
                        ? bcmul(bcdiv($shareEur, $grossEur, 6), '100', 4)
                        : '0.0000';
                }

                $totalAssigned = bcadd($totalAssigned, $shareEur, 4);

                $distributions[] = [
                    'postback_log_id'      => $postbackLogId,
                    'affiliate_account_id' => $affiliateAccountId,
                    'payee_user_id'        => $rule->payee_user_id,
                    'payee_role'           => $rule->payee_role,
                    'gross_revenue_eur'    => $grossEur,
                    'share_percentage'     => $sharePercent,
                    'share_amount_eur'     => $shareEur,
                    'calculated_at'        => now(),
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ];
            }

            // Auto-assign remainder to admin ONLY if no explicit admin rules defined for this account
            $remainder = bcsub($grossEur, $totalAssigned, 4);
            if (bccomp($remainder, '0', 4) > 0) {
                // Check if this account has any explicit admin commission rules
                $hasAdminRules = CommissionRule::forAccount($affiliateAccountId)
                    ->whereNull('deleted_at')
                    ->where('payee_role', 'admin')
                    ->exists();

                if (!$hasAdminRules) {
                    // Fallback: assign remainder to first active admin (legacy behaviour)
                    $adminUser = User::where('role', 'admin')
                        ->where('is_active', true)
                        ->first();

                    if ($adminUser) {
                        $adminPercent = (bccomp($grossEur, '0', 4) > 0)
                            ? bcmul(bcdiv($remainder, $grossEur, 6), '100', 4)
                            : '0.0000';

                        $distributions[] = [
                            'postback_log_id'      => $postbackLogId,
                            'affiliate_account_id' => $affiliateAccountId,
                            'payee_user_id'        => $adminUser->id,
                            'payee_role'           => 'admin',
                            'gross_revenue_eur'    => $grossEur,
                            'share_percentage'     => $adminPercent,
                            'share_amount_eur'     => $remainder,
                            'calculated_at'        => now(),
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ];
                    }
                }
                // If admin rules exist: remainder stays with the company (not auto-assigned)
                // Individual admin shares were already processed in the rules loop above.
            }

            // Bulk insert all rows
            if (!empty($distributions)) {
                RevenueDistribution::insert($distributions);
            }

            // Mark postback as processed
            $log->update(['is_processed' => true]);

            Log::info("RevenueDistributionService: distributed postback {$postbackLogId}", [
                'gross_eur'      => $grossEur,
                'distributions'  => count($distributions),
                'total_assigned' => $totalAssigned,
            ]);

            // Notify admins async (non-blocking, non-fatal)
            try {
                $admins = User::where('role', 'admin')->where('is_active', true)->get();
                if ($admins->isNotEmpty()) {
                    // Enrich distributions with payee names for email
                    $payeeIds   = array_column($distributions, 'payee_user_id');
                    $payeeNames = User::whereIn('id', $payeeIds)->pluck('name', 'id');
                    $enriched   = array_map(fn($d) => array_merge($d, [
                        'payee_name' => $payeeNames[$d['payee_user_id']] ?? 'N/A',
                    ]), $distributions);

                    $freshLog = PostbackLog::find($postbackLogId);
                    if ($freshLog) {
                        $freshLog->load('trackingCode');
                        foreach ($admins as $admin) {
                            Mail::to($admin->email)->queue(new RevenueReceivedMail($freshLog, $enriched));
                        }
                    }
                }
            } catch (\Throwable $mailErr) {
                Log::warning('RevenueDistributionService: email notification failed', [
                    'error' => $mailErr->getMessage(),
                ]);
            }
        });
    }
}
