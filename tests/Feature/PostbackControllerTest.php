<?php

namespace Tests\Feature;

use App\Models\AffiliateAccount;
use App\Models\ExchangeRate;
use App\Models\TrackingCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PostbackControllerTest
 *
 * Tests the public GET /postback endpoint.
 * Uses RefreshDatabase for clean state per test.
 */
class PostbackControllerTest extends TestCase
{
    use RefreshDatabase;

    private string $validSecret = 'test_secret_123';
    private TrackingCode $trackingCode;

    protected function setUp(): void
    {
        parent::setUp();

        // Override postback secret in config
        config(['postback.secret' => $this->validSecret]);

        // Seed minimal data
        $account            = AffiliateAccount::factory()->create();
        $this->trackingCode = TrackingCode::factory()->create([
            'affiliate_account_id' => $account->id,
            'code'                 => 'zyanis',
            'is_active'            => true,
        ]);

        // Seed EUR rate (so conversion doesn't hit external API)
        ExchangeRate::create([
            'currency_from' => 'USD',
            'currency_to'   => 'EUR',
            'rate'          => '0.920000',
            'rate_date'     => today()->toDateString(),
            'source'        => 'test',
        ]);
    }

    /** @test */
    public function invalid_secret_returns_400(): void
    {
        $response = $this->getJson('/postback?code=zyanis&revenue=100&currency=USD&secret=WRONG');

        $response->assertStatus(400)
                 ->assertJson(['status' => 'invalid']);
    }

    /** @test */
    public function missing_secret_returns_400(): void
    {
        $response = $this->getJson('/postback?code=zyanis&revenue=100&currency=USD');

        $response->assertStatus(400)
                 ->assertJson(['status' => 'invalid']);
    }

    /** @test */
    public function valid_postback_creates_log_and_returns_200(): void
    {
        $response = $this->get("/postback?code=zyanis&revenue=100&currency=USD&secret={$this->validSecret}");

        $response->assertStatus(200)
                 ->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('postback_logs', [
            'tracking_code_id' => $this->trackingCode->id,
            'currency'         => 'USD',
            'is_valid'         => 1,
        ]);
    }

    /** @test */
    public function eur_currency_skips_conversion_and_has_no_exchange_rate(): void
    {
        // Create a tracking code for EUR test
        $account = AffiliateAccount::factory()->create();
        $code    = TrackingCode::factory()->create([
            'affiliate_account_id' => $account->id,
            'code'                 => 'eur_test',
            'is_active'            => true,
        ]);

        $response = $this->get("/postback?code=eur_test&revenue=50&currency=EUR&secret={$this->validSecret}");

        $response->assertStatus(200);

        $this->assertDatabaseHas('postback_logs', [
            'tracking_code_id'   => $code->id,
            'currency'           => 'EUR',
            'revenue_amount_eur' => '50.0000',
            'exchange_rate_id'   => null,
        ]);
    }

    /** @test */
    public function inactive_tracking_code_returns_validation_error(): void
    {
        $account = AffiliateAccount::factory()->create();
        TrackingCode::factory()->create([
            'affiliate_account_id' => $account->id,
            'code'                 => 'inactive_code',
            'is_active'            => false,
        ]);

        $response = $this->getJson("/postback?code=inactive_code&revenue=100&currency=USD&secret={$this->validSecret}");

        // Validation rule: code must exist in tracking_codes (active check is controller-level)
        // The exists rule on DB passes but controller returns 404 on firstOrFail
        $response->assertStatus(404);
    }

    /** @test */
    public function missing_required_params_returns_422(): void
    {
        // Missing code and revenue
        $response = $this->getJson("/postback?currency=USD&secret={$this->validSecret}");

        $response->assertStatus(422)
                 ->assertJsonPath('error_code', 'VALIDATION_ERROR');
    }
}
