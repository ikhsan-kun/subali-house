<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;
use NotificationChannels\WebPush\WebPushChannel;

class PaymentReminderNotification extends Notification
{
    use Queueable;

    protected $booking;

    public function __construct($booking)
    {
        $this->booking = $booking;
    }

    public function via($notifiable)
    {
        return ['database', WebPushChannel::class];
    }

    public function toArray($notifiable)
    {
        $daysLeft = $this->booking?->daysRemaining() ?? 0;
        $roomNumber = $this->booking?->room?->room_number ?? 'kamar';

        return [
            'title' => 'Reminder Pembayaran',
            'message' => "Masa sewa kamar {$roomNumber} akan berakhir dalam {$daysLeft} hari. Segera lakukan pembayaran untuk memperpanjang sewa.",
            'booking_id' => $this->booking?->id,
            'days_left' => $daysLeft,
        ];
    }

    public function toWebPush($notifiable, $notification)
    {
        $daysLeft = $this->booking?->daysRemaining() ?? 0;
        return (new WebPushMessage)
            ->title('⚠️ Reminder Pembayaran')
            ->icon('/icon.png')
            ->body("Masa sewa Anda akan berakhir dalam {$daysLeft} hari. Jangan lupa bayar!")
            ->action('Bayar Sekarang', 'payment');
    }
}
