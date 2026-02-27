<?php

namespace Tests\Unit;

use App\Models\AffiliateAccount;
use App\Models\CommissionRule;
use App\Models\User;
use App\Services\CommissionRuleValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CommissionRuleValidatorTest
 *
 * Tests the commission rule business logic (all methods are static):
 * - validateTotalPercentage: prevents exceeding 100% per account
 * - getCurrentTotalPercentage: returns sum of existing % rules
 * - getRemainingPercentage: 100 minus current total
 */
class CommissionRuleValidatorTest extends TestCase
{
    use RefreshDatabase;

    private AffiliateAccount $account;
    private User $affiliateUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account       = AffiliateAccount::factory()->create();
        $this->affiliateUser = User::factory()->create(['role' => 'affiliate']);
    }

    /** @test */
    public function validate_returns_false_when_adding_rule_would_exceed_100_percent(): void
    {
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $this->affiliateUser->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 80.0,
            'priority'             => 1,
        ]);

        // 80 + 25 = 105 > 100 → false
        $result = CommissionRuleValidator::validateTotalPercentage(
            affiliateAccountId: $this->account->id,
            newAmount: '25',
            type: 'percentage'
        );

        $this->assertFalse($result);
    }

    /** @test */
    public function validate_returns_true_when_percentage_is_exactly_100(): void
    {
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $this->affiliateUser->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 80.0,
            'priority'             => 1,
        ]);

        // 80 + 20 = 100 → true
        $result = CommissionRuleValidator::validateTotalPercentage(
            affiliateAccountId: $this->account->id,
            newAmount: '20',
            type: 'percentage'
        );

        $this->assertTrue($result);
    }

    /** @test */
    public function validate_returns_true_for_first_rule_on_account(): void
    {
        $result = CommissionRuleValidator::validateTotalPercentage(
            affiliateAccountId: $this->account->id,
            newAmount: '50',
            type: 'percentage'
        );

        $this->assertTrue($result);
    }

    /** @test */
    public function validate_excludes_specified_rule_id_when_updating(): void
    {
        $rule = CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $this->affiliateUser->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 80.0,
            'priority'             => 1,
        ]);

        // Updating the same rule to 100% — its own 80 excluded, total becomes 100
        $result = CommissionRuleValidator::validateTotalPercentage(
            affiliateAccountId: $this->account->id,
            newAmount: '100',
            type: 'percentage',
            excludeRuleId: $rule->id
        );

        $this->assertTrue($result);
    }

    /** @test */
    public function validate_ignores_fixed_type_rules_when_checking_percentage_total(): void
    {
        // Fixed rule — does NOT consume percentage budget
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $this->affiliateUser->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'fixed',
            'amount'               => 500.0,
            'priority'             => 1,
        ]);

        $result = CommissionRuleValidator::validateTotalPercentage(
            affiliateAccountId: $this->account->id,
            newAmount: '100',
            type: 'percentage'
        );

        $this->assertTrue($result);
    }

    /** @test */
    public function get_current_total_and_remaining_percentage_are_accurate(): void
    {
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $this->affiliateUser->id,
            'payee_role'           => 'affiliate',
            'type'                 => 'percentage',
            'amount'               => 60.0,
            'priority'             => 1,
        ]);

        $referrer = User::factory()->create(['role' => 'referrer']);
        CommissionRule::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'payee_user_id'        => $referrer->id,
            'payee_role'           => 'referrer',
            'type'                 => 'percentage',
            'amount'               => 10.0,
            'priority'             => 2,
        ]);

        $total = CommissionRuleValidator::getCurrentTotalPercentage($this->account->id);
        $this->assertEquals('70', $total); // sum() returns unformatted

        $remaining = CommissionRuleValidator::getRemainingPercentage($this->account->id);
        // 100.0000 - 70 = 30.0000
        $this->assertEquals('30.0000', $remaining);
    }
}
