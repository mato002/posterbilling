<?php

namespace App\Notifications;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentSuccessfulNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly BillingSubscription $subscription,
        private readonly BillingInvoice $invoice,
        private readonly string $reference
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'log'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Payment Successful')
            ->line('Your subscription payment was successful.')
            ->line('Invoice: '.$this->invoice->invoice_number)
            ->line('Reference: '.$this->reference);
    }

    public function toArray(object $notifiable): array
    {
        return ['subscription_id' => $this->subscription->id, 'invoice_id' => $this->invoice->id, 'event' => 'payment_successful'];
    }
}
