<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE tenants MODIFY face_encoding LONGTEXT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tenants MODIFY face_encoding TEXT NULL");
    }
};