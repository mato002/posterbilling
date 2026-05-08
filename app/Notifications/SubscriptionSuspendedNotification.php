<?php

namespace App\Notifications;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionSuspendedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly BillingSubscription $subscription, private readonly BillingInvoice $invoice)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'log'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Subscription Suspended')
            ->line('Your subscription was suspended due to overdue payment.')
            ->line('Outstanding balance: KES '.number_format((float) $this->invoice->balance, 2));
    }

    public function toArray(object $notifiable): array
    {
        return ['subscription_id' => $this->subscription->id, 'invoice_id' => $this->invoice->id, 'event' => 'subscription_suspended'];
    }
}
