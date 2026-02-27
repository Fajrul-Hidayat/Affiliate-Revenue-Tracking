<?php

namespace Tests\Feature;

use App\Models\AffiliateAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * AffiliateAccountControllerTest
 *
 * Tests CRUD on /api/v1/affiliate-accounts.
 * Admin: full CRUD. Manager: can read. Non-manager/affiliate: 403 on write.
 */
class AffiliateAccountControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private User $affiliate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin     = User::factory()->create(['role' => 'admin',     'is_active' => true]);
        $this->manager   = User::factory()->create(['role' => 'manager',   'is_active' => true]);
        $this->affiliate = User::factory()->create(['role' => 'affiliate', 'is_active' => true]);
    }

    // ── Index ────────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_list_accounts(): void
    {
        Sanctum::actingAs($this->admin);
        AffiliateAccount::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/affiliate-accounts');

        $response->assertOk()
                 ->assertJsonPath('success', true);
    }

    /** @test */
    public function manager_can_list_accounts(): void
    {
        Sanctum::actingAs($this->manager);
        AffiliateAccount::factory()->count(2)->create();

        $response = $this->getJson('/api/v1/affiliate-accounts');

        $response->assertOk();
    }

    /** @test */
    public function unauthenticated_user_cannot_list_accounts(): void
    {
        $response = $this->getJson('/api/v1/affiliate-accounts');
        $response->assertStatus(401);
    }

    // ── Store ────────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_create_account(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/affiliate-accounts', [
            'account_name' => 'Gamma Team',
            'is_active'    => true,
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true);

        $this->assertDatabaseHas('affiliate_accounts', ['account_name' => 'Gamma Team']);
    }

    /** @test */
    public function manager_cannot_create_account(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->postJson('/api/v1/affiliate-accounts', [
            'account_name' => 'Delta Group',
        ]);

        $response->assertStatus(403);
    }

    // ── Update ───────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_update_account(): void
    {
        Sanctum::actingAs($this->admin);
        $account = AffiliateAccount::factory()->create(['account_name' => 'Old Name']);

        $response = $this->putJson("/api/v1/affiliate-accounts/{$account->id}", [
            'account_name' => 'New Name',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('affiliate_accounts', ['id' => $account->id, 'account_name' => 'New Name']);
    }

    // ── Destroy ──────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_soft_delete_account(): void
    {
        Sanctum::actingAs($this->admin);
        $account = AffiliateAccount::factory()->create();

        $response = $this->deleteJson("/api/v1/affiliate-accounts/{$account->id}");

        $response->assertOk()
                 ->assertJsonPath('success', true);

        $this->assertSoftDeleted('affiliate_accounts', ['id' => $account->id]);
    }
}
