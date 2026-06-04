<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Room;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin User (only if not exists)
        User::firstOrCreate(
            ['email' => 'subalihouse@gmail.com'],
            [
                'name' => 'Admin Subali House',
                'password' => Hash::make('adminsubali123'),
                'role' => 'admin',
            ]
        );

        // Create User Test (only if not exists)
        User::firstOrCreate(
            ['email' => 'user@test.com'],
            [
                'name' => 'User Test',
                'password' => Hash::make('password'),
                'role' => 'user',
            ]
        );

        // Create sample rooms (only if none exist)
        if (Room::count() == 0) {
            $rooms = [
                ['id' => 1, 'room_number' => 'Kamar 1', 'floor' => 1, 'price' => 500000.00, 'status' => 'occupied', 'description' => null],
                ['id' => 2, 'room_number' => 'Kamar 2', 'floor' => 1, 'price' => 500000.00, 'status' => 'occupied', 'description' => null],
                ['id' => 3, 'room_number' => 'Kamar 3', 'floor' => 1, 'price' => 500000.00, 'status' => 'occupied', 'description' => null],
                ['id' => 4, 'room_number' => 'Kamar 4', 'floor' => 1, 'price' => 500000.00, 'status' => 'available', 'description' => null],
                ['id' => 5, 'room_number' => 'Kamar 5', 'floor' => 2, 'price' => 500000.00, 'status' => 'available', 'description' => null],
                ['id' => 6, 'room_number' => 'Kamar 6', 'floor' => 2, 'price' => 500000.00, 'status' => 'available', 'description' => null],
                ['id' => 7, 'room_number' => 'Kamar 7', 'floor' => 2, 'price' => 500000.00, 'status' => 'booked', 'description' => null],
                ['id' => 8, 'room_number' => 'Kamar 8', 'floor' => 2, 'price' => 500000.00, 'status' => 'occupied', 'description' => null],
                ['id' => 9, 'room_number' => 'Kamar 9', 'floor' => 3, 'price' => 500000.00, 'status' => 'available', 'description' => null],
                ['id' => 10, 'room_number' => 'Kamar 10', 'floor' => 3, 'price' => 500000.00, 'status' => 'available', 'description' => null],
                ['id' => 11, 'room_number' => 'Kamar 11', 'floor' => 3, 'price' => 500000.00, 'status' => 'available', 'description' => null],
                ['id' => 12, 'room_number' => 'Kamar 12', 'floor' => 3, 'price' => 500000.00, 'status' => 'available', 'description' => null],
            ];

            foreach ($rooms as $room) {
                \Illuminate\Support\Facades\DB::table('rooms')->insert($room);
            }
        }

        $this->command->info('Database seeded successfully!');
        $this->command->info('Admin login: admin@kos.com / password');
    }
}