<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Seed the initial campus rooms.
     */
    public function run(): void
    {
        $rooms = [
            [
                'name' => 'Ruang Rapat A',
                'location' => 'Gedung A Lantai 2',
                'capacity' => 20,
                'facilities' => ['Proyektor', 'AC', 'Whiteboard', 'Wi-Fi'],
                'is_available' => true,
            ],
            [
                'name' => 'Lab Komputer 1',
                'location' => 'Gedung B Lantai 1',
                'capacity' => 40,
                'facilities' => ['40 Komputer', 'Proyektor', 'AC', 'Wi-Fi'],
                'is_available' => true,
            ],
            [
                'name' => 'Aula Kampus',
                'location' => 'Gedung Utama Lantai 1',
                'capacity' => 200,
                'facilities' => ['Panggung', 'Sound System', 'Proyektor', 'AC', 'Wi-Fi'],
                'is_available' => true,
            ],
        ];

        foreach ($rooms as $room) {
            Room::query()->updateOrCreate(
                ['name' => $room['name']],
                $room,
            );
        }
    }
}
