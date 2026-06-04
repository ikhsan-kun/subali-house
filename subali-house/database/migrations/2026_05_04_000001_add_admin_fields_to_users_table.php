<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $col = $table->string('role')->default('user');
                if (Schema::hasColumn('users', 'password')) {
                    $col->after('password');
                }
            }

            if (!Schema::hasColumn('users', 'is_admin')) {
                $col = $table->boolean('is_admin')->default(false);
                if (Schema::hasColumn('users', 'role')) {
                    $col->after('role');
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_admin')) {
                $table->dropColumn('is_admin');
            }

            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
        });
    }
};