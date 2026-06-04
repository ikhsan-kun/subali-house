<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('access_logs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('tenant_id')->nullable();
        $table->string('access_type');
        $table->string('access_method')->default('face');
        $table->string('rfid_code')->nullable();
        $table->string('access_status')->default('success');
        $table->string('door_status')->default('locked');
        $table->string('ip_address')->nullable();
        $table->text('notes')->nullable();
        $table->timestamps();
        $table->foreign('tenant_id')
              ->references('id')
              ->on('tenants')
              ->onDelete('set null');
        $table->index('access_type');
        $table->index('access_status');
        $table->index('created_at');
    });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('access_logs');
    }
};
