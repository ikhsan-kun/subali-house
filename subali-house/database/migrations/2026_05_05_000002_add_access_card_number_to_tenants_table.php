<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'access_card_number')) {
                $table->integer('access_card_number')->nullable()->after('rfid_code');
            }

            if (!Schema::hasColumn('tenants', 'rfid_code')) {
                $table->string('rfid_code')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'access_card_number')) {
                $table->dropColumn('access_card_number');
            }
        });
    }
};