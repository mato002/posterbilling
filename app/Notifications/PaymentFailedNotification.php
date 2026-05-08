<?php

namespace App\Notifications;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentFailedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly BillingSubscription $subscription,
        private readonly BillingInvoice $invoice,
        private readonly string $reason
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'log'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Payment Failed')
            ->line('We could not collect your subscription payment.')
            ->line('Reason: '.$this->reason)
            ->line('Please update your payment method.');
    }

    public function toArray(object $notifiable): array
    {
        return ['subscription_id' => $this->subscription->id, 'invoice_id' => $this->invoice->id, 'reason' => $this->reason, 'event' => 'payment_failed'];
    }
}
