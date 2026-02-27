<?php

namespace Tests\Feature;

use App\Models\AffiliateAccount;
use App\Models\CommissionRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CommissionRuleControllerTest
 *
 * Tests the 100% cap enforcement on commission rule creation/update.
 */
class CommissionRuleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private AffiliateAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminUser = User::factory()->create(['role' => 'admin']);
        $this->account   = AffiliateAccount::factory()->create();
    }

    /** @test */
    public function admin_can_create_commission_rule(): void
    {
        $payee = User::factory()->create(['role' => 'affiliate']);

        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->postJson('/api/v1/commission-rules', [
                'affiliate_account_id' => $this->account->id,
                'payee_user_id'        => $payee->id,
                'payee_role'           => 'affiliate',
                'type'                 => 'percentage',
                'amount'               => 40,
                'priority'             => 1,
            ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true);

        $this->assertDatabaseHas('commission_rules', [
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $payee->id,
            'amount'               => 40,
        ]);
    }

    /** @test */
    public function cannot_exceed_100_percent_total(): void
    {
        $payee1 = User::factory()->create(['role' => 'affiliate']);
        $payee2 = User::factory()->create(['role' => 'referrer']);

        // First rule: 70%
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $payee1->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 70.0000,
        ]);

        // Try to add 40% — would make 110%
        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->postJson('/api/v1/commission-rules', [
                'affiliate_account_id' => $this->account->id,
                'payee_user_id'        => $payee2->id,
                'payee_role'           => 'referrer',
                'type'                 => 'percentage',
                'amount'               => 40,
                'priority'             => 2,
            ]);

        $response->assertStatus(422)
                 ->assertJsonPath('error_code', 'PERCENTAGE_EXCEEDS_100');
    }

    /** @test */
    public function update_rule_validates_against_others(): void
    {
        $payee1 = User::factory()->create(['role' => 'affiliate']);
        $payee2 = User::factory()->create(['role' => 'referrer']);

        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $payee1->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 60.0000,
        ]);

        $rule2 = CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $payee2->id,
            'payee_role'           => 'referrer',
            'type'                 => 'percentage',
            'amount'               => 30.0000,
        ]);

        // Try to update rule2 from 30% to 60% — total would be 120%
        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->putJson("/api/v1/commission-rules/{$rule2->id}", [
                'type'   => 'percentage',
                'amount' => 60,
            ]);

        $response->assertStatus(422)
                 ->assertJsonPath('error_code', 'PERCENTAGE_EXCEEDS_100');
    }

    /** @test */
    public function non_admin_cannot_create_commission_rules(): void
    {
        $affiliate = User::factory()->create(['role' => 'affiliate']);
        $payee     = User::factory()->create(['role' => 'affiliate']);

        $response = $this->actingAs($affiliate, 'sanctum')
            ->postJson('/api/v1/commission-rules', [
                'affiliate_account_id' => $this->account->id,
                'payee_user_id'        => $payee->id,
                'payee_role'           => 'affiliate',
                'type'                 => 'percentage',
                'amount'               => 50,
            ]);

        $response->assertStatus(403)
                 ->assertJsonPath('error_code', 'FORBIDDEN');
    }
}
