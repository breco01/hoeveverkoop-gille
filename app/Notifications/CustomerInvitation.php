<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerInvitation extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $token
    ) {}

    /**
     * Determine the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the customer invitation email.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('Welkom bij het bestelplatform van Hoeveverkoop Gille')
            ->greeting('Beste ' . $notifiable->name . ',')
            ->line('Er werd voor jou een account aangemaakt op het bestelplatform van Hoeveverkoop Gille.')
            ->line('Via dit platform kun je eenvoudig bestellingen plaatsen, je eerdere bestellingen raadplegen en de status van je leveringen opvolgen.')
            ->line('Om je account te activeren, vragen we je eerst een persoonlijk wachtwoord in te stellen.')
            ->action('Mijn wachtwoord instellen', $url)
            ->line('Deze link is tijdelijk geldig. Is de link verlopen? Dan kun je via de loginpagina een nieuwe aanvragen.')
            ->salutation("Met vriendelijke groeten,\nHoeveverkoop Gille");
    }
}