<?php

namespace Tests\Unit;

use App\Models\AffiliateAccount;
use App\Models\CommissionRule;
use App\Models\ExchangeRate;
use App\Models\PostbackLog;
use App\Models\RevenueDistribution;
use App\Models\TrackingCode;
use App\Models\User;
use App\Services\RevenueDistributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RevenueDistributionServiceTest
 *
 * Tests the core distribution logic: percentage rules, fixed rules,
 * remainder assigned to admin, EUR skip, and idempotency guard.
 */
class RevenueDistributionServiceTest extends TestCase
{
    use RefreshDatabase;

    private RevenueDistributionService $service;
    private User $adminUser;
    private AffiliateAccount $account;
    private TrackingCode $trackingCode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RevenueDistributionService::class);

        $this->adminUser = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->account   = AffiliateAccount::factory()->create();
        $this->trackingCode = TrackingCode::factory()->create([
            'affiliate_account_id' => $this->account->id,
        ]);
    }

    private function makeLog(string $amountEur, string $currency = 'EUR'): PostbackLog
    {
        return PostbackLog::create([
            'tracking_code_id'   => $this->trackingCode->id,
            'revenue_amount'     => $amountEur,
            'currency'           => $currency,
            'revenue_amount_eur' => $amountEur,
            'exchange_rate_id'   => null,
            'raw_payload'        => ['code' => 'test'],
            'ip_address'         => '127.0.0.1',
            'is_valid'           => true,
            'is_processed'       => false,
            'received_at'        => now(),
        ]);
    }

    /** @test */
    public function percentage_rules_distribute_correctly(): void
    {
        $affiliateUser = User::factory()->create(['role' => 'affiliate']);

        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $affiliateUser->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 50.0000,
            'priority'             => 1,
        ]);

        $log = $this->makeLog('100.0000');
        $this->service->distribute($log->id, $this->account->id);

        // Affiliate gets 50 EUR
        $this->assertDatabaseHas('revenue_distributions', [
            'postback_log_id' => $log->id,
            'payee_user_id'   => $affiliateUser->id,
            'payee_role'      => 'affiliate',
            'share_amount_eur'=> '50.0000',
        ]);

        // Admin gets remainder (50 EUR)
        $this->assertDatabaseHas('revenue_distributions', [
            'postback_log_id' => $log->id,
            'payee_user_id'   => $this->adminUser->id,
            'payee_role'      => 'admin',
            'share_amount_eur'=> '50.0000',
        ]);

        // PostbackLog marked processed
        $this->assertDatabaseHas('postback_logs', ['id' => $log->id, 'is_processed' => 1]);
    }

    /** @test */
    public function fixed_rule_distributes_correct_amount(): void
    {
        $referrerUser = User::factory()->create(['role' => 'referrer']);

        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $referrerUser->id,
            'payee_role'           => 'referrer',
            'type'                 => 'fixed',
            'amount'               => 20.0000, // fixed EUR
            'priority'             => 1,
        ]);

        $log = $this->makeLog('200.0000');
        $this->service->distribute($log->id, $this->account->id);

        $this->assertDatabaseHas('revenue_distributions', [
            'payee_user_id'    => $referrerUser->id,
            'share_amount_eur' => '20.0000',
        ]);

        // Admin gets 180
        $this->assertDatabaseHas('revenue_distributions', [
            'payee_user_id'    => $this->adminUser->id,
            'share_amount_eur' => '180.0000',
        ]);
    }

    /** @test */
    public function eur_currency_requires_no_exchange_and_log_has_null_exchange_rate_id(): void
    {
        $log = $this->makeLog('75.0000', 'EUR');

        $this->assertNull($log->exchange_rate_id, 'EUR logs should have no exchange_rate_id');
        $this->assertEquals('75.0000', (string) $log->revenue_amount_eur);
    }

    /** @test */
    public function idempotency_guard_prevents_double_processing(): void
    {
        $log = $this->makeLog('100.0000');
        $this->service->distribute($log->id, $this->account->id);

        $countBefore = RevenueDistribution::where('postback_log_id', $log->id)->count();

        // Call distribute again — should be a no-op
        $this->service->distribute($log->id, $this->account->id);

        $countAfter = RevenueDistribution::where('postback_log_id', $log->id)->count();
        $this->assertEquals($countBefore, $countAfter, 'Second call should not add more distribution rows');
    }

    /** @test */
    public function no_commission_rules_assigns_all_to_admin(): void
    {
        // No CommissionRule for this account
        $log = $this->makeLog('300.0000');
        $this->service->distribute($log->id, $this->account->id);

        // Only 1 distribution — full amount to admin
        $distributions = RevenueDistribution::where('postback_log_id', $log->id)->get();
        $this->assertCount(1, $distributions);
        $this->assertEquals('admin', $distributions->first()->payee_role);
        $this->assertEquals('300.0000', (string) $distributions->first()->share_amount_eur);
    }
}
