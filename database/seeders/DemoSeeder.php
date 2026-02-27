<?php

namespace Database\Seeders;

use App\Models\AffiliateAccount;
use App\Models\AccountUserRole;
use App\Models\CommissionRule;
use App\Models\ExchangeRate;
use App\Models\PostbackLog;
use App\Models\RevenueDistribution;
use App\Models\TrackingCode;
use App\Models\User;
use App\Models\WeeklyReport;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * DemoSeeder
 *
 * Seeds 2 months of realistic demo data so the app looks "live" from day one.
 *
 * What this generates:
 *  - 5 users (admin, manager, 2 affiliates, 1 referrer)
 *  - 2 affiliate accounts with tracking codes & commission rules
 *  - 8 weeks of daily exchange rates (USD, GBP → EUR)
 *  - ~120 postback logs spread across 2 months (EUR + USD mix)
 *  - Revenue distributions for all processed logs
 *  - 8 weekly reports (generated status, with JSON summary)
 */
class DemoSeeder extends Seeder
{
    // ─── Commission rule config ───────────────────────────────────────────────
    private const ACCOUNT1_RULES = [
        ['role' => 'affiliate', 'type' => 'percentage', 'amount' => 60, 'priority' => 1], // affiliate1 60%
        ['role' => 'manager',   'type' => 'percentage', 'amount' => 10, 'priority' => 2], // manager 10%
        // admin gets 30% remainder
    ];

    private const ACCOUNT2_RULES = [
        ['role' => 'affiliate', 'type' => 'percentage', 'amount' => 70, 'priority' => 1], // affiliate2 70%
        ['role' => 'referrer',  'type' => 'percentage', 'amount' => 5,  'priority' => 2], // referrer 5%
        // admin gets 25% remainder
    ];

    // Simulate realistic daily revenue ranges per account (EUR)
    private const DAILY_REVENUE_RANGES = [
        'alpha' => ['min' => 200,  'max' => 1500],
        'beta'  => ['min' => 100,  'max' => 800],
    ];

    public function run(): void
    {
        $this->command->info('🌱 DemoSeeder: Creating users...');
        [$admin, $manager, $aff1, $aff2, $referrer] = $this->createUsers();

        $this->command->info('🌱 DemoSeeder: Creating accounts, tracking codes & rules...');
        [$acc1, $acc2] = $this->createAccounts($admin, $manager, $aff1, $aff2, $referrer);
        $tc1 = TrackingCode::where('code', 'alpha_track_1')->first();
        $tc2 = TrackingCode::where('code', 'beta_track_1')->first();

        $this->command->info('🌱 DemoSeeder: Seeding 8 weeks of exchange rates...');
        $this->seedExchangeRates();

        $this->command->info('🌱 DemoSeeder: Generating 2 months of postback logs & distributions...');
        $this->generateHistoricalData($admin, $manager, $aff1, $aff2, $referrer, $acc1, $acc2, $tc1, $tc2);

        $this->command->info('🌱 DemoSeeder: Generating 8 weekly reports...');
        $this->generateWeeklyReports();

        $this->command->info('✅ DemoSeeder complete! App loaded with 2 months of demo data.');
    }

    // ─── Users ────────────────────────────────────────────────────────────────

    private function createUsers(): array
    {
        $admin = User::firstOrCreate(['email' => 'admin@example.com'], [
            'name'      => 'Admin Boss',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $manager = User::firstOrCreate(['email' => 'manager@example.com'], [
            'name'      => 'Manager John',
            'password'  => Hash::make('password'),
            'role'      => 'manager',
            'is_active' => true,
        ]);

        $aff1 = User::firstOrCreate(['email' => 'affiliate1@example.com'], [
            'name'      => 'Affiliate Alice',
            'password'  => Hash::make('password'),
            'role'      => 'affiliate',
            'is_active' => true,
        ]);

        $aff2 = User::firstOrCreate(['email' => 'affiliate2@example.com'], [
            'name'      => 'Affiliate Jane',
            'password'  => Hash::make('password'),
            'role'      => 'affiliate',
            'is_active' => true,
        ]);

        $referrer = User::firstOrCreate(['email' => 'referrer@example.com'], [
            'name'      => 'Referrer Bob',
            'password'  => Hash::make('password'),
            'role'      => 'referrer',
            'is_active' => true,
        ]);

        return [$admin, $manager, $aff1, $aff2, $referrer];
    }

    // ─── Accounts ─────────────────────────────────────────────────────────────

    private function createAccounts($admin, $manager, $aff1, $aff2, $referrer): array
    {
        $acc1 = AffiliateAccount::firstOrCreate(['account_name' => 'Alpha Team']);
        $acc2 = AffiliateAccount::firstOrCreate(['account_name' => 'Beta Squad']);

        // Assign roles to accounts
        $this->assignRole($acc1->id, $manager->id, 'manager');
        $this->assignRole($acc1->id, $aff1->id,    'affiliate');
        $this->assignRole($acc2->id, $aff2->id,    'affiliate');
        $this->assignRole($acc2->id, $referrer->id, 'referrer');

        // Tracking codes
        TrackingCode::firstOrCreate(['code' => 'alpha_track_1'], [
            'affiliate_account_id' => $acc1->id,
            'description'          => 'Alpha Main Campaign',
            'is_active'            => true,
        ]);
        TrackingCode::firstOrCreate(['code' => 'beta_track_1'], [
            'affiliate_account_id' => $acc2->id,
            'description'          => 'Beta Main Campaign',
            'is_active'            => true,
        ]);

        // Commission rules for Account 1
        if (CommissionRule::where('affiliate_account_id', $acc1->id)->count() === 0) {
            CommissionRule::create([
                'affiliate_account_id' => $acc1->id,
                'payee_user_id'        => $aff1->id,
                'payee_role'           => 'affiliate',
                'type'                 => 'percentage',
                'amount'               => 60,
                'priority'             => 1,
            ]);
            CommissionRule::create([
                'affiliate_account_id' => $acc1->id,
                'payee_user_id'        => $manager->id,
                'payee_role'           => 'manager',
                'type'                 => 'percentage',
                'amount'               => 10,
                'priority'             => 2,
            ]);
        }

        // Commission rules for Account 2
        if (CommissionRule::where('affiliate_account_id', $acc2->id)->count() === 0) {
            CommissionRule::create([
                'affiliate_account_id' => $acc2->id,
                'payee_user_id'        => $aff2->id,
                'payee_role'           => 'affiliate',
                'type'                 => 'percentage',
                'amount'               => 70,
                'priority'             => 1,
            ]);
            CommissionRule::create([
                'affiliate_account_id' => $acc2->id,
                'payee_user_id'        => $referrer->id,
                'payee_role'           => 'referrer',
                'type'                 => 'percentage',
                'amount'               => 5,
                'priority'             => 2,
            ]);
        }

        return [$acc1, $acc2];
    }

    private function assignRole(int $accountId, int $userId, string $role): void
    {
        AccountUserRole::firstOrCreate(
            ['affiliate_account_id' => $accountId, 'user_id' => $userId],
            ['role' => $role]
        );
    }

    // ─── Exchange Rates ───────────────────────────────────────────────────────

    private function seedExchangeRates(): void
    {
        // Seed realistic weekly exchange rates for past 8 weeks
        $usdRates = [0.918, 0.922, 0.916, 0.924, 0.920, 0.915, 0.919, 0.921, 0.925, 0.917, 0.923, 0.920, 0.916, 0.918];
        $gbpRates = [1.168, 1.172, 1.165, 1.175, 1.170, 1.162, 1.169, 1.173, 1.176, 1.164, 1.171, 1.168, 1.163, 1.166];

        for ($week = 0; $week < 9; $week++) {
            $date = now()->subWeeks($week)->startOfWeek()->toDateString();

            $usdRate = $usdRates[array_rand($usdRates)];
            $gbpRate = $gbpRates[array_rand($gbpRates)];

            ExchangeRate::firstOrCreate(
                ['currency_from' => 'USD', 'currency_to' => 'EUR', 'rate_date' => $date],
                ['rate' => $usdRate, 'source' => 'demo']
            );
            ExchangeRate::firstOrCreate(
                ['currency_from' => 'GBP', 'currency_to' => 'EUR', 'rate_date' => $date],
                ['rate' => $gbpRate, 'source' => 'demo']
            );
        }
    }

    // ─── Historical Postback + Distributions ─────────────────────────────────

    private function generateHistoricalData($admin, $manager, $aff1, $aff2, $referrer, $acc1, $acc2, $tc1, $tc2): void
    {
        // Skip if already seeded
        if (PostbackLog::count() > 0) {
            $this->command->warn('  ↳ PostbackLogs already exist, skipping historical data generation.');
            return;
        }

        $startDate = now()->subWeeks(8)->startOfWeek();
        $endDate   = now()->subDays(1); // yesterday
        $current   = $startDate->copy();

        while ($current->lte($endDate)) {
            // 3-5 postbacks per day across both accounts
            $dailyCount = rand(2, 5);

            for ($i = 0; $i < $dailyCount; $i++) {
                $useAcc1   = (bool) rand(0, 1);
                $tc        = $useAcc1 ? $tc1 : $tc2;
                $account   = $useAcc1 ? $acc1 : $acc2;
                $range     = $useAcc1 ? self::DAILY_REVENUE_RANGES['alpha'] : self::DAILY_REVENUE_RANGES['beta'];

                // Alternate between EUR and USD
                $currency  = ($i % 2 === 0) ? 'EUR' : 'USD';
                $revenue   = rand($range['min'] * 100, $range['max'] * 100) / 100;

                // Get exchange rate for USD
                $rateRecord   = null;
                $revenueEur   = (string) $revenue;
                if ($currency === 'USD') {
                    $rateRecord = ExchangeRate::where('currency_from', 'USD')
                        ->where('currency_to', 'EUR')
                        ->where('rate_date', '<=', $current->toDateString())
                        ->orderByDesc('rate_date')
                        ->first();
                    if ($rateRecord) {
                        $revenueEur = bcmul((string) $revenue, (string) $rateRecord->rate, 4);
                    }
                }

                $receivedAt = $current->copy()->addHours(rand(1, 22))->addMinutes(rand(0, 59));

                $log = PostbackLog::create([
                    'tracking_code_id'   => $tc->id,
                    'revenue_amount'     => $revenue,
                    'currency'           => $currency,
                    'revenue_amount_eur' => $revenueEur,
                    'exchange_rate_id'   => $rateRecord?->id,
                    'raw_payload'        => [
                        'code'     => $tc->code,
                        'revenue'  => $revenue,
                        'currency' => $currency,
                        'secret'   => '***',
                    ],
                    'ip_address'   => '185.' . rand(100, 255) . '.' . rand(1, 254) . '.' . rand(1, 254),
                    'is_valid'     => true,
                    'is_processed' => true,
                    'received_at'  => $receivedAt,
                ]);

                // Distribute revenue
                $this->distribute($log, $account, $revenueEur, $receivedAt, $admin, $manager, $aff1, $aff2, $referrer);
            }

            $current->addDay();
        }
    }

    private function distribute($log, $account, string $grossEur, Carbon $calculatedAt, $admin, $manager, $aff1, $aff2, $referrer): void
    {
        $rules = CommissionRule::where('affiliate_account_id', $account->id)
            ->orderBy('priority')
            ->get();

        $remaining = $grossEur;
        $distRows  = [];

        foreach ($rules as $rule) {
            if ($rule->type === 'percentage') {
                $share      = bcmul($grossEur, bcdiv((string) $rule->amount, '100', 6), 4);
                $percentage = (string) $rule->amount;
            } else {
                $share      = bcmul((string) $rule->amount, '1', 4);
                $percentage = bcdiv(bcmul($share, '100', 4), $grossEur, 4);
            }

            $remaining = bcsub($remaining, $share, 4);

            $distRows[] = [
                'postback_log_id'      => $log->id,
                'affiliate_account_id' => $account->id,
                'payee_user_id'        => $rule->payee_user_id,
                'payee_role'           => $rule->payee_role,
                'gross_revenue_eur'    => $grossEur,
                'share_percentage'     => $percentage,
                'share_amount_eur'     => $share,
                'calculated_at'        => $calculatedAt,
            ];
        }

        // Admin gets the remainder
        $adminPercentage = bcdiv(bcmul($remaining, '100', 4), $grossEur, 4);
        $distRows[] = [
            'postback_log_id'      => $log->id,
            'affiliate_account_id' => $account->id,
            'payee_user_id'        => $admin->id,
            'payee_role'           => 'admin',
            'gross_revenue_eur'    => $grossEur,
            'share_percentage'     => $adminPercentage,
            'share_amount_eur'     => $remaining,
            'calculated_at'        => $calculatedAt,
        ];

        foreach ($distRows as $row) {
            RevenueDistribution::create(array_merge($row, [
                'created_at' => $calculatedAt,
                'updated_at' => $calculatedAt,
            ]));
        }
    }

    // ─── Weekly Reports ───────────────────────────────────────────────────────

    private function generateWeeklyReports(): void
    {
        if (WeeklyReport::count() > 0) {
            $this->command->warn('  ↳ WeeklyReports already exist, skipping.');
            return;
        }

        for ($week = 8; $week >= 1; $week--) {
            $weekStart = now()->subWeeks($week)->startOfWeek();
            $weekEnd   = $weekStart->copy()->endOfWeek();

            // Calculate totals for this week from database
            $distributions = RevenueDistribution::whereBetween('calculated_at', [
                $weekStart->startOfDay()->toDateTimeString(),
                $weekEnd->endOfDay()->toDateTimeString(),
            ])->get();

            $grossEur       = '0.0000';
            $affiliateShare = '0.0000';
            $managerShare   = '0.0000';
            $referrerShare  = '0.0000';
            $adminProfit    = '0.0000';
            $seenLogs       = [];

            foreach ($distributions as $dist) {
                if (!in_array($dist->postback_log_id, $seenLogs)) {
                    $grossEur   = bcadd($grossEur, (string) $dist->gross_revenue_eur, 4);
                    $seenLogs[] = $dist->postback_log_id;
                }
                match ($dist->payee_role) {
                    'affiliate' => $affiliateShare = bcadd($affiliateShare, (string) $dist->share_amount_eur, 4),
                    'manager'   => $managerShare   = bcadd($managerShare,   (string) $dist->share_amount_eur, 4),
                    'referrer'  => $referrerShare  = bcadd($referrerShare,  (string) $dist->share_amount_eur, 4),
                    'admin'     => $adminProfit    = bcadd($adminProfit,    (string) $dist->share_amount_eur, 4),
                };
            }

            $summary = [
                'week_start'            => $weekStart->toDateString(),
                'week_end'              => $weekEnd->toDateString(),
                'total_gross_eur'       => $grossEur,
                'total_affiliate_share' => $affiliateShare,
                'total_manager_share'   => $managerShare,
                'total_referrer_share'  => $referrerShare,
                'total_admin_profit'    => $adminProfit,
                'postback_count'        => count($seenLogs),
                'generated_at'          => now()->toIso8601String(),
            ];

            // Save as JSON file
            $filename = 'reports/weekly_' . $weekStart->format('Y-m-d') . '.json';
            Storage::disk('local')->put($filename, json_encode($summary, JSON_PRETTY_PRINT));
            $fileSizeKb = round(Storage::disk('local')->size($filename) / 1024, 2);

            WeeklyReport::create([
                'week_start'   => $weekStart->toDateString(),
                'week_end'     => $weekEnd->toDateString(),
                'file_path'    => $filename,
                'file_size_kb' => $fileSizeKb ?: 0.1,
                'generated_at' => now(),
                'status'       => 'generated',
            ]);
        }
    }
}
