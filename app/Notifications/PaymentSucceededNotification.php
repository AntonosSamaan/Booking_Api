<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentSucceededNotification extends Notification
{
    use Queueable;

    protected $payment;

    /**
     * Create a new notification instance.
     */
    public function __construct(Payment $payment)
    {
        $this->payment = $payment;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray($notifiable): array
    {
        return [
            'title' => 'Payment Successful',
            'message' => 'Your payment of ' . number_format($this->payment->amount, 2) . ' ' . strtoupper($this->payment->currency) . ' was successful. Your booking is now confirmed.',
            'payment_id' => $this->payment->id,
            'booking_id' => $this->payment->booking_id,
        ];
    }
}
