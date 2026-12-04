<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_a_room(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $createResponse = $this->postJson('/api/rooms', [
            'name' => 'Ruang Sidang',
            'location' => 'Gedung C Lantai 3',
            'capacity' => 25,
            'facilities' => ['Proyektor', 'AC'],
            'is_available' => true,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Ruang Sidang')
            ->assertJsonPath('data.capacity', 25);

        $roomId = $createResponse->json('data.id');

        $this->putJson("/api/rooms/{$roomId}", [
            'name' => 'Ruang Sidang Utama',
            'location' => 'Gedung C Lantai 3',
            'capacity' => 30,
            'facilities' => ['Proyektor', 'AC', 'Whiteboard'],
            'is_available' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ruang Sidang Utama')
            ->assertJsonPath('data.capacity', 30);

        $this->deleteJson("/api/rooms/{$roomId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('rooms', ['id' => $roomId]);
    }

    public function test_mahasiswa_cannot_create_a_room(): void
    {
        $mahasiswa = User::factory()->create();
        Sanctum::actingAs($mahasiswa);

        $this->postJson('/api/rooms', [
            'name' => 'Ruang Ilegal',
            'location' => 'Gedung X',
            'capacity' => 10,
        ])->assertForbidden();

        $this->assertDatabaseMissing('rooms', ['name' => 'Ruang Ilegal']);
    }

    public function test_room_capacity_must_be_positive(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/rooms', [
            'name' => 'Ruang Nol',
            'location' => 'Gedung A',
            'capacity' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('capacity');
    }
}
