<?php

namespace App\Notifications;

use App\Models\BillingSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CardVerificationFailedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly BillingSubscription $subscription, private readonly string $reason)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'log'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Card Verification Failed')
            ->line('We could not verify your card.')
            ->line('Reason: '.$this->reason);
    }

    public function toArray(object $notifiable): array
    {
        return ['subscription_id' => $this->subscription->id, 'reason' => $this->reason, 'event' => 'card_verification_failed'];
    }
}
