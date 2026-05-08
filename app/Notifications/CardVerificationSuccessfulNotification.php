<?php

namespace App\Notifications;

use App\Models\BillingSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CardVerificationSuccessfulNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly BillingSubscription $subscription)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'log'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Card Verification Successful')
            ->line('Your card has been verified for recurring subscription billing.')
            ->line('Subscription ID: '.$this->subscription->id);
    }

    public function toArray(object $notifiable): array
    {
        return ['subscription_id' => $this->subscription->id, 'event' => 'card_verification_successful'];
    }
}
