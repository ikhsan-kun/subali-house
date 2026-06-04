<?php

namespace App\Observers;

use App\Models\Payment;
use App\Models\Booking;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

class PaymentObserver
{
    /**
     * Handle the Payment "created" event.
     */
    public function created(Payment $payment): void
    {
        try {
            // Only act on successful payments
            if ($payment->payment_status !== Payment::STATUS_SUCCESS) {
                return;
            }

            $booking = $payment->booking;
            if (!$booking) {
                Log::warning('PaymentObserver: booking not found for payment id ' . $payment->id);
                return;
            }

            // Ensure booking payment status is set to paid
            if (!in_array($booking->payment_status, [Booking::PAYMENT_PAID, 'success', 'settlement', 'capture'])) {
                $booking->update([
                    'payment_status' => Booking::PAYMENT_PAID,
                    'payment_date' => $payment->paid_at ?? now(),
                ]);
            }

            // Update room status to occupied if available
            if ($booking->room) {
                $booking->room->update(['status' => \App\Models\Room::STATUS_OCCUPIED]);
            }

            // Activate tenant and set room_id
            $tenant = $booking->tenant;
            if ($tenant) {
                if ($tenant->status !== Tenant::STATUS_ACTIVE) {
                    $tenant->update([
                        'status' => Tenant::STATUS_ACTIVE,
                        'room_id' => $booking->room_id,
                    ]);
                }
            } else {
                Log::warning('PaymentObserver: tenant not found for booking id ' . $booking->id);
            }
        } catch (\Exception $e) {
            Log::error('PaymentObserver error: ' . $e->getMessage());
        }
    }
}
