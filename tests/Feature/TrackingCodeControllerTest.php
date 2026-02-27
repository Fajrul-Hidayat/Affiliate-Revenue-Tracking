<?php

namespace Tests\Feature;

use App\Models\AffiliateAccount;
use App\Models\TrackingCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * TrackingCodeControllerTest
 *
 * Tests CRUD on /api/v1/tracking-codes.
 * Validates unique code constraint and role-based access.
 */
class TrackingCodeControllerTest extends TestCase
{
    use RefreshDatabase;

    private User             $admin;
    private User             $manager;
    private AffiliateAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin   = User::factory()->create(['role' => 'admin',   'is_active' => true]);
        $this->manager = User::factory()->create(['role' => 'manager', 'is_active' => true]);
        $this->account = AffiliateAccount::factory()->create();
    }

    // ── Index ────────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_list_tracking_codes(): void
    {
        Sanctum::actingAs($this->admin);
        TrackingCode::factory()->count(3)->create(['affiliate_account_id' => $this->account->id]);

        $response = $this->getJson('/api/v1/tracking-codes');

        $response->assertOk()
                 ->assertJsonPath('success', true);
    }

    // ── Store ────────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_create_tracking_code(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/tracking-codes', [
            'affiliate_account_id' => $this->account->id,
            'code'                 => 'unique_code_xyz',
            'description'          => 'Test Campaign',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true);

        $this->assertDatabaseHas('tracking_codes', ['code' => 'unique_code_xyz']);
    }

    /** @test */
    public function duplicate_code_is_rejected(): void
    {
        Sanctum::actingAs($this->admin);

        TrackingCode::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'code'                 => 'taken_code',
        ]);

        $response = $this->postJson('/api/v1/tracking-codes', [
            'affiliate_account_id' => $this->account->id,
            'code'                 => 'taken_code',
            'description'          => 'Duplicate',
        ]);

        $response->assertStatus(422)
                 ->assertJsonPath('error_code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function manager_cannot_create_tracking_code(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->postJson('/api/v1/tracking-codes', [
            'affiliate_account_id' => $this->account->id,
            'code'                 => 'manager_attempt',
        ]);

        $response->assertStatus(403);
    }

    // ── Update ───────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_deactivate_tracking_code(): void
    {
        Sanctum::actingAs($this->admin);
        $code = TrackingCode::factory()->create([
            'affiliate_account_id' => $this->account->id,
            'is_active'            => true,
        ]);

        $response = $this->putJson("/api/v1/tracking-codes/{$code->id}", [
            'is_active' => false,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('tracking_codes', ['id' => $code->id, 'is_active' => 0]);
    }

    // ── Destroy ──────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_soft_delete_tracking_code(): void
    {
        Sanctum::actingAs($this->admin);
        $code = TrackingCode::factory()->create(['affiliate_account_id' => $this->account->id]);

        $response = $this->deleteJson("/api/v1/tracking-codes/{$code->id}");

        $response->assertOk()
                 ->assertJsonPath('success', true);

        $this->assertSoftDeleted('tracking_codes', ['id' => $code->id]);
    }
}
