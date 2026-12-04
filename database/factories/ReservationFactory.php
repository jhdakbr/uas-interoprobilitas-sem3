<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startTime = fake()->dateTimeBetween('+1 day', '+10 days');

        return [
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'purpose' => fake()->sentence(6),
            'start_time' => $startTime,
            'end_time' => (clone $startTime)->modify('+2 hours'),
            'status' => ReservationStatus::Pending,
            'rejection_reason' => null,
        ];
    }

    /**
     * Indicate that the reservation has been approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReservationStatus::Approved,
        ]);
    }

    /**
     * Indicate that the reservation has been rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReservationStatus::Rejected,
            'rejection_reason' => fake()->sentence(),
        ]);
    }

    /**
     * Indicate that the reservation has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReservationStatus::Cancelled,
        ]);
    }
}
