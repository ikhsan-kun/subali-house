<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_configs', function (Blueprint $table) {
        $table->id();
        $table->string('device_name');
        $table->string('device_type');
        $table->string('ip_address')->nullable();
        $table->integer('port')->default(80);
        $table->string('mac_address')->nullable();
        $table->string('status')->default('active');
        $table->timestamp('last_online')->nullable();
        $table->text('settings')->nullable();
        $table->timestamps();
        $table->index('device_type');
        $table->index('status');
    });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_configs');
    }
};
