<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AuthControllerTest
 *
 * Tests login token issuance and logout token revocation.
 */
class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function login_with_valid_credentials_returns_token(): void
    {
        $user = User::factory()->create([
            'email'    => 'admin@test.com',
            'password' => bcrypt('secret123'),
            'role'     => 'admin',
            'is_active'=> true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'admin@test.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure([
                     'data' => ['access_token', 'user' => ['id', 'name', 'email', 'role']],
                 ]);
    }

    /** @test */
    public function login_with_wrong_password_returns_401(): void
    {
        User::factory()->create([
            'email'    => 'user@test.com',
            'password' => bcrypt('correct_password'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'user@test.com',
            'password' => 'wrong_password',
        ]);

        $response->assertStatus(401)
                 ->assertJsonPath('error_code', 'INVALID_CREDENTIALS');
    }

    /** @test */
    public function inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email'     => 'inactive@test.com',
            'password'  => bcrypt('password123'),
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'inactive@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
                 ->assertJsonPath('error_code', 'ACCOUNT_INACTIVE');
    }

    /** @test */
    public function logout_revokes_current_token(): void
    {
        $user  = User::factory()->create(['is_active' => true]);
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        // Token should now be revoked from the database
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    /** @test */
    public function unauthenticated_access_to_protected_route_returns_401(): void
    {
        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(401)
                 ->assertJsonPath('error_code', 'UNAUTHENTICATED');
    }
}
