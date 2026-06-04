<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use NotificationChannels\WebPush\WebPushMessage;
use NotificationChannels\WebPush\WebPushChannel;

class PaymentSuccessNotification extends Notification
{
    use Queueable;

    protected $payment;

    public function __construct($payment)
    {
        $this->payment = $payment;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast', WebPushChannel::class];
    }

    public function toArray($notifiable)
    {
        $booking = $this->payment->booking;
        $roomNumber = $booking?->room?->room_number ?? 'kamar';
        $endDate = $booking?->end_date;

        return [
            'title' => 'Pembayaran Berhasil',
            'message' => "Pembayaran untuk kamar {$roomNumber} telah berhasil. Masa sewa Anda diperpanjang hingga " . ($endDate ? $endDate->format('d M Y') : 'tidak diketahui') . ".",
            'payment_id' => $this->payment->id,
            'amount' => $this->payment->amount,
        ];
    }

    public function toBroadcast($notifiable)
    {
        $roomNumber = $this->payment->booking?->room?->room_number ?? 'kamar';

        return new BroadcastMessage([
            'title' => 'Pembayaran Berhasil',
            'message' => "Pembayaran untuk kamar {$roomNumber} telah berhasil.",
        ]);
    }

    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title('Pembayaran Berhasil!')
            ->icon('/icon.png')
            ->body("Pembayaran Anda sebesar Rp " . number_format($this->payment->amount, 0, ',', '.') . " telah berhasil.")
            ->action('Lihat Detail', 'payment_detail');
    }
}
