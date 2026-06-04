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
            ['email' => 'admin@kos.com'],
            [
                'name' => 'Admin Kos',
                'password' => Hash::make('password'),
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
            $floors = [1, 2, 3];
            foreach ($floors as $floor) {
                for ($i = 1; $i <= 4; $i++) {
                    $roomNumber = $floor . str_pad($i, 2, '0', STR_PAD_LEFT);
                    Room::create([
                        'room_number' => $roomNumber,
                        'floor' => $floor,
                        'price' => 1500000 + ($floor * 250000),
                        'status' => 'available',
                        'description' => "Kamar kost lantai {$floor} nomor {$roomNumber}. Fasilitas lengkap.",
                    ]);
                }
            }
        }

        $this->command->info('Database seeded successfully!');
        $this->command->info('Admin login: admin@kos.com / password');
    }
}