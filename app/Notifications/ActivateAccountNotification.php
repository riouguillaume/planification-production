<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail d'activation de compte (P2, C2, C11).
 *
 * Le jeton en clair n'existe que dans ce message ; la base n'en garde que
 * l'empreinte. Le message demande un mot de passe distinct de celui de
 * Microsoft 365 (spécification 001, § 4 bis).
 */
class ActivateAccountNotification extends Notification
{
    public function __construct(
        #[\SensitiveParameter] private readonly string $token,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $hours = intdiv((int) config('auth.passwords.activations.expire'), 60);

        return (new MailMessage)
            ->subject('Activation de votre compte')
            ->greeting('Bonjour '.$notifiable->first_name.',')
            ->line('Un compte vient d\'être créé pour vous sur l\'application '.config('app.name').'.')
            ->line('Pour l\'activer, choisissez votre mot de passe (12 caractères minimum).')
            ->line('Choisissez un mot de passe différent de celui de votre compte Microsoft 365.')
            ->action('Activer mon compte', $this->activationUrl($notifiable))
            ->line("Ce lien est valable {$hours} heures et ne peut servir qu'une seule fois.")
            ->line('À votre première connexion, vous configurerez la double authentification sur votre téléphone.')
            ->salutation('Cordialement,');
    }

    private function activationUrl(User $notifiable): string
    {
        return route('account.activation', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
    }
}
