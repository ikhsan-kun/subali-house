<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'subalihouse@gmail.com')->first();

        if (!$admin) {
            $admin = new User();
            $admin->name = 'Admin Subali House';
            $admin->email = 'subalihouse@gmail.com';
        }

        $admin->password = Hash::make('adminsubali123');

        if (Schema::hasColumn('users', 'role')) {
            $admin->role = 'admin';
        }

        if (Schema::hasColumn('users', 'is_admin')) {
            $admin->is_admin = true;
        }

        $admin->save();
    }
}