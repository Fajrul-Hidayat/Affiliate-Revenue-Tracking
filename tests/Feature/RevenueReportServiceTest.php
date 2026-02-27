<?php

namespace Tests\Feature;

use App\Models\AffiliateAccount;
use App\Models\AccountUserRole;
use App\Models\CommissionRule;
use App\Models\ExchangeRate;
use App\Models\PostbackLog;
use App\Models\RevenueDistribution;
use App\Models\TrackingCode;
use App\Models\User;
use App\Services\RevenueDistributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * RevenueReportServiceTest
 *
 * Tests that the revenue summary endpoint (/api/v1/revenue/summary)
 * returns role-filtered data correctly for admin, manager, and affiliate.
 */
class RevenueReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private User             $admin;
    private User             $manager;
    private User             $affiliate;
    private AffiliateAccount $account;
    private TrackingCode     $trackingCode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin     = User::factory()->create(['role' => 'admin',     'is_active' => true]);
        $this->manager   = User::factory()->create(['role' => 'manager',   'is_active' => true]);
        $this->affiliate = User::factory()->create(['role' => 'affiliate', 'is_active' => true]);

        $this->account = AffiliateAccount::factory()->create(['account_name' => 'Alpha Team']);

        // Assign manager and affiliate to this account
        AccountUserRole::create([
            'affiliate_account_id' => $this->account->id,
            'user_id'              => $this->manager->id,
            'role'                 => 'manager',
        ]);
        AccountUserRole::create([
            'affiliate_account_id' => $this->account->id,
            'user_id'              => $this->affiliate->id,
            'role'                 => 'affiliate',
        ]);

        $this->trackingCode = TrackingCode::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'is_active'            => true,
        ]);

        // Commission rules: 60% affiliate, 10% manager → 30% admin remainder
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $this->affiliate->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 60,
            'priority'             => 1,
        ]);
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $this->manager->id,
            'payee_role'           => 'manager',
            'type'                 => 'percentage',
            'amount'               => 10,
            'priority'             => 2,
        ]);

        // Create a processed postback log + distributions: €1000 gross
        $log = PostbackLog::create([
            'tracking_code_id'   => $this->trackingCode->id,
            'revenue_amount'     => '1000.0000',
            'currency'           => 'EUR',
            'revenue_amount_eur' => '1000.0000',
            'exchange_rate_id'   => null,
            'raw_payload'        => ['code' => 'alpha'],
            'ip_address'         => '127.0.0.1',
            'is_valid'           => true,
            'is_processed'       => true,
            'received_at'        => now(),
        ]);

        $distributions = [
            ['payee_user_id' => $this->affiliate->id, 'payee_role' => 'affiliate', 'share_amount_eur' => '600.0000', 'share_percentage' => '60.0000'],
            ['payee_user_id' => $this->manager->id,   'payee_role' => 'manager',   'share_amount_eur' => '100.0000', 'share_percentage' => '10.0000'],
            ['payee_user_id' => $this->admin->id,     'payee_role' => 'admin',     'share_amount_eur' => '300.0000', 'share_percentage' => '30.0000'],
        ];

        foreach ($distributions as $dist) {
            RevenueDistribution::create(array_merge($dist, [
                'postback_log_id'       => $log->id,
                'affiliate_account_id'  => $this->account->id,
                'revenue_amount_eur'    => '1000.0000',
                'gross_revenue_eur'     => '1000.0000',
                'calculated_at'         => now(),
            ]));
        }
    }

    // ── Admin ────────────────────────────────────────────────────────────────

    /** @test */
    public function admin_summary_shows_total_gross_and_net_profit(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/v1/revenue/summary');

        $response->assertOk()
                 ->assertJsonPath('success', true);

        $data = $response->json('data');

        // Admin sees full gross
        $this->assertEquals('1000.0000', $data['total_gross_eur']);
        // Admin net profit = admin share = 300
        $this->assertEquals('300.0000', $data['total_admin_profit_eur']);
    }

    // ── Manager ──────────────────────────────────────────────────────────────

    /** @test */
    public function manager_summary_shows_only_assigned_account_data(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->getJson('/api/v1/revenue/summary');

        $response->assertOk();

        $data = $response->json('data');

        // Non-admin roles receive 'my_share_eur' key, not full breakdown
        $this->assertArrayHasKey('my_share_eur', $data);
        // Manager's share = managerShare(100) + adminProfit(300) per aggregateSummary logic
        $this->assertEquals('400.0000', $data['my_share_eur']);
    }

    // ── Affiliate ────────────────────────────────────────────────────────────

    /** @test */
    public function affiliate_summary_shows_only_their_own_share(): void
    {
        Sanctum::actingAs($this->affiliate);

        $response = $this->getJson('/api/v1/revenue/summary');

        $response->assertOk();

        $data = $response->json('data');

        // Non-admin roles receive 'my_share_eur' key
        $this->assertArrayHasKey('my_share_eur', $data);
        // Affiliate sees only their own row → affiliateShare = 600
        $this->assertEquals('600.0000', $data['my_share_eur']);
    }

    // ── Distributions list ───────────────────────────────────────────────────

    /** @test */
    public function admin_can_see_all_distributions(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/v1/revenue/distributions');

        $response->assertOk();

        // 3 distribution rows created in setUp
        $data = $response->json('data');
        $rows = $data['data'] ?? $data;
        $this->assertCount(3, $rows);
    }

    /** @test */
    public function affiliate_only_sees_their_own_distributions(): void
    {
        Sanctum::actingAs($this->affiliate);

        $response = $this->getJson('/api/v1/revenue/distributions');

        $response->assertOk();

        $data = $response->json('data');
        $rows = $data['data'] ?? $data;

        // Affiliate only sees their own row (600 EUR)
        $this->assertCount(1, $rows);
        $this->assertEquals('600.0000', $rows[0]['share_amount_eur']);
    }
}
