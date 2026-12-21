<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail envoyé après la réinitialisation de la double authentification
 * d'un compte par un administrateur (P5, R5, C11) : le mot de passe a été
 * invalidé, l'utilisateur en choisit un nouveau par le lien de
 * réinitialisation (broker « users », 60 minutes, usage unique).
 */
class TwoFactorResetNotification extends Notification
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
        $minutes = (int) config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Réinitialisation de votre double authentification')
            ->greeting('Bonjour '.$notifiable->first_name.',')
            ->line('Un administrateur a réinitialisé la double authentification de votre compte.')
            ->line('Par sécurité, votre mot de passe a été invalidé : choisissez-en un nouveau (12 caractères minimum, différent de celui de Microsoft 365).')
            ->action('Choisir un nouveau mot de passe', route('password.reset', [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]))
            ->line("Ce lien est valable {$minutes} minutes et ne peut servir qu'une seule fois. Passé ce délai, utilisez « Mot de passe oublié » sur la page de connexion.")
            ->line('À la connexion suivante, vous configurerez de nouveau la double authentification sur votre téléphone.')
            ->salutation('Cordialement,');
    }
}
