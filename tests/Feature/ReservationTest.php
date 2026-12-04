<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_create_a_reservation(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();
        Sanctum::actingAs($mahasiswa);

        $response = $this->postJson('/api/reservations', [
            'room_id' => $room->id,
            'purpose' => 'Rapat organisasi mahasiswa',
            'start_time' => '2027-02-01 09:00:00',
            'end_time' => '2027-02-01 11:00:00',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonPath('data.room_id', $room->id)
            ->assertJsonPath('data.user_id', $mahasiswa->id);

        $this->assertDatabaseHas('reservations', [
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'purpose' => 'Rapat organisasi mahasiswa',
            'status' => 'PENDING',
        ]);
    }

    public function test_overlapping_reservation_returns_409(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();

        Reservation::factory()->approved()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'start_time' => '2027-02-02 09:00:00',
            'end_time' => '2027-02-02 11:00:00',
        ]);

        Sanctum::actingAs($mahasiswa);

        $this->postJson('/api/reservations', [
            'room_id' => $room->id,
            'purpose' => 'Kegiatan bentrok',
            'start_time' => '2027-02-02 10:00:00',
            'end_time' => '2027-02-02 12:00:00',
        ])
            ->assertConflict()
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_mahasiswa_cannot_update_another_students_reservation(): void
    {
        $owner = User::factory()->create();
        $otherStudent = User::factory()->create();
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'purpose' => 'Tujuan awal',
            'start_time' => '2027-02-03 09:00:00',
            'end_time' => '2027-02-03 11:00:00',
        ]);

        Sanctum::actingAs($otherStudent);

        $this->putJson("/api/reservations/{$reservation->id}", [
            'purpose' => 'Tujuan yang diubah',
        ])->assertForbidden();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'purpose' => 'Tujuan awal',
        ]);
    }

    public function test_petugas_can_approve_a_reservation(): void
    {
        $mahasiswa = User::factory()->create();
        $petugas = User::factory()->petugas()->create();
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'start_time' => '2027-02-04 09:00:00',
            'end_time' => '2027-02-04 11:00:00',
        ]);

        Sanctum::actingAs($petugas);

        $this->patchJson("/api/reservations/{$reservation->id}/status", [
            'status' => ReservationStatus::Approved->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'APPROVED',
            'rejection_reason' => null,
        ]);
    }

    public function test_mahasiswa_can_cancel_their_own_reservation(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'start_time' => '2027-02-05 09:00:00',
            'end_time' => '2027-02-05 11:00:00',
        ]);

        Sanctum::actingAs($mahasiswa);

        $this->patchJson("/api/reservations/{$reservation->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'CANCELLED',
        ]);
    }

    public function test_rejecting_a_reservation_requires_a_reason(): void
    {
        $mahasiswa = User::factory()->create();
        $petugas = User::factory()->petugas()->create();
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'start_time' => '2027-02-06 09:00:00',
            'end_time' => '2027-02-06 11:00:00',
        ]);

        Sanctum::actingAs($petugas);

        $this->patchJson("/api/reservations/{$reservation->id}/status", [
            'status' => ReservationStatus::Rejected->value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rejection_reason');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'PENDING',
        ]);
    }

    public function test_reservation_cannot_use_an_unavailable_room(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->unavailable()->create();
        Sanctum::actingAs($mahasiswa);

        $this->postJson('/api/reservations', [
            'room_id' => $room->id,
            'purpose' => 'Kegiatan di ruang tutup',
            'start_time' => '2027-02-07 09:00:00',
            'end_time' => '2027-02-07 11:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('room_id');

        $this->assertDatabaseCount('reservations', 0);
    }
}
