<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('phone');
        $table->text('address')->nullable();
        $table->string('photo')->nullable();
        $table->text('face_encoding')->nullable();
        $table->string('rfid_code')->unique()->nullable();
        $table->unsignedBigInteger('room_id')->nullable();
        $table->date('registration_date')->nullable();
        $table->string('status')->default('active');
        $table->timestamps();
        $table->foreign('room_id')
              ->references('id')
              ->on('rooms')
              ->onDelete('set null');
    });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
