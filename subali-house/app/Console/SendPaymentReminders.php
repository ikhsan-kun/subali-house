<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Booking;
use App\Notifications\PaymentReminderNotification;

class SendPaymentReminders extends Command
{
    protected $signature = 'reminders:payment';
    protected $description = 'Send payment reminders to users';

    public function handle()
    {
        // Kirim reminder 7 hari sebelum jatuh tempo
        $bookings = Booking::whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
            ->whereDate('end_date', now()->addDays(7))
            ->with(['room', 'tenant.user'])
            ->get();

        foreach ($bookings as $booking) {
            if ($booking->tenant?->user) {
                $booking->tenant->user->notify(new PaymentReminderNotification($booking));
            }
        }

        $this->info("Sent {$bookings->count()} payment reminders");
    }
}
