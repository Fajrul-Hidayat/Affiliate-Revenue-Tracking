<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * UserControllerTest
 *
 * Tests CRUD operations on /api/v1/users (Admin only).
 */
class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $nonAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin    = User::factory()->create(['role' => 'admin',   'is_active' => true]);
        $this->nonAdmin = User::factory()->create(['role' => 'manager', 'is_active' => true]);
    }

    // ── Index ────────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_list_users(): void
    {
        Sanctum::actingAs($this->admin);
        User::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/users');

        $response->assertOk()
                 ->assertJsonPath('success', true);
    }

    /** @test */
    public function non_admin_cannot_list_users(): void
    {
        Sanctum::actingAs($this->nonAdmin);

        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(403)
                 ->assertJsonPath('error_code', 'FORBIDDEN');
    }

    // ── Store ────────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_create_user(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/users', [
            'name'     => 'New Affiliate',
            'email'    => 'newaffiliate@example.com',
            'password' => 'password1234',
            'role'     => 'affiliate',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', ['email' => 'newaffiliate@example.com']);
    }

    /** @test */
    public function admin_cannot_create_user_with_duplicate_email(): void
    {
        Sanctum::actingAs($this->admin);
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/v1/users', [
            'name'     => 'Duplicate',
            'email'    => 'taken@example.com',
            'password' => 'password123',
            'role'     => 'affiliate',
        ]);

        $response->assertStatus(422);
    }

    // ── Update ───────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_update_user_role(): void
    {
        Sanctum::actingAs($this->admin);
        $user = User::factory()->create(['role' => 'affiliate']);

        $response = $this->putJson("/api/v1/users/{$user->id}", [
            'role' => 'manager',
        ]);

        $response->assertOk()
                 ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'manager']);
    }

    // ── Destroy ──────────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_soft_delete_user(): void
    {
        Sanctum::actingAs($this->admin);
        $user = User::factory()->create();

        $response = $this->deleteJson("/api/v1/users/{$user->id}");

        $response->assertOk()
                 ->assertJsonPath('success', true);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    /** @test */
    public function non_admin_cannot_delete_user(): void
    {
        Sanctum::actingAs($this->nonAdmin);
        $user = User::factory()->create();

        $response = $this->deleteJson("/api/v1/users/{$user->id}");

        $response->assertStatus(403);
    }
}
