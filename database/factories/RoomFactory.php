<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'location' => fake()->streetAddress(),
            'capacity' => fake()->numberBetween(10, 100),
            'facilities' => ['Proyektor', 'AC', 'Wi-Fi'],
            'is_available' => true,
        ];
    }

    /**
     * Indicate that the room is not available for reservation.
     */
    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_available' => false,
        ]);
    }
}
