<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
       Schema::create('payments', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('booking_id')->nullable();
        $table->decimal('amount', 10, 2);
        $table->string('payment_method');
        $table->string('payment_status')->default('pending');
        $table->string('transaction_id')->nullable();
        $table->text('midtrans_response')->nullable();
        $table->timestamp('paid_at')->nullable();
        $table->timestamps();
        $table->foreign('booking_id')
              ->references('id')
              ->on('bookings')
              ->onDelete('cascade');
    });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
