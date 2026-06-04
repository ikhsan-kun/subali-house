<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
       Schema::create('bookings', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('tenant_id')->nullable();
        $table->unsignedBigInteger('room_id')->nullable();
        $table->date('booking_date');
        $table->date('start_date');
        $table->date('end_date')->nullable();
        $table->integer('duration_months')->default(1);
        $table->decimal('total_amount', 10, 2);
        $table->string('payment_status')->default('pending');
        $table->string('midtrans_order_id')->nullable();
        $table->string('midtrans_payment_type')->nullable();
        $table->string('midtrans_transaction_id')->nullable();
        $table->timestamp('payment_date')->nullable();
        $table->timestamps();
        $table->foreign('tenant_id')
              ->references('id')
              ->on('tenants')
              ->onDelete('cascade');
        $table->foreign('room_id')
              ->references('id')
              ->on('rooms')
              ->onDelete('cascade');
    });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
