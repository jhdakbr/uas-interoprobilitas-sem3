<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_mahasiswa_account(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@kampus.test',
            'password' => 'Password123!',
            'role' => 'ADMIN',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'budi@kampus.test')
            ->assertJsonPath('data.role', 'MAHASISWA');

        $this->assertDatabaseHas('users', [
            'email' => 'budi@kampus.test',
            'role' => 'MAHASISWA',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'budi@kampus.test',
            'role' => 'ADMIN',
        ]);
    }

    public function test_login_returns_a_sanctum_token(): void
    {
        $user = User::factory()->create([
            'email' => 'login@kampus.test',
            'password' => 'Password123!',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login@kampus.test',
            'password' => 'Password123!',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user', 'token', 'token_type'],
            ]);

        $token = $response->json('data.token');

        $this->assertIsString($token);
        $this->assertNotEmpty($token);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'login@kampus.test');
    }

    public function test_private_endpoint_without_a_token_returns_401(): void
    {
        $this->getJson('/api/me')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }
}
