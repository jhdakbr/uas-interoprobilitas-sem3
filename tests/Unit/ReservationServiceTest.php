<?php

namespace Tests\Unit;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_detects_conflicting_schedules(): void
    {
        $room = Room::factory()->create();
        $student = User::factory()->create();

        Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'start_time' => '2027-03-01 09:00:00',
            'end_time' => '2027-03-01 11:00:00',
            'status' => ReservationStatus::Pending,
        ]);

        $service = app(ReservationService::class);

        $this->assertTrue($service->hasScheduleConflict(
            $room->id,
            Carbon::parse('2027-03-01 10:00:00'),
            Carbon::parse('2027-03-01 12:00:00'),
        ));

        $this->assertFalse($service->hasScheduleConflict(
            $room->id,
            Carbon::parse('2027-03-01 11:00:00'),
            Carbon::parse('2027-03-01 13:00:00'),
        ));
    }

    public function test_it_creates_a_reservation_when_the_schedule_does_not_conflict(): void
    {
        $room = Room::factory()->create();
        $student = User::factory()->create();
        $service = app(ReservationService::class);

        $reservation = $service->create($student, [
            'room_id' => $room->id,
            'purpose' => 'Belajar kelompok',
            'start_time' => '2027-03-02 13:00:00',
            'end_time' => '2027-03-02 15:00:00',
        ]);

        $this->assertModelExists($reservation);
        $this->assertSame($student->id, $reservation->user_id);
        $this->assertSame($room->id, $reservation->room_id);
        $this->assertSame(ReservationStatus::Pending, $reservation->status);
    }
}
