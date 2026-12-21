<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail « mot de passe oublié » (P8, C3, C11).
 *
 * Le jeton en clair n'existe que dans ce message ; la base n'en garde que
 * l'empreinte. L'expéditeur vient de la configuration (MAIL_FROM_ADDRESS).
 */
class ResetPasswordNotification extends Notification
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
        $minutes = (int) config('auth.passwords.'.config('fortify.passwords').'.expire');

        return (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe')
            ->greeting('Bonjour '.$notifiable->first_name.',')
            ->line('Une demande de réinitialisation du mot de passe de votre compte a été reçue.')
            ->action('Choisir un nouveau mot de passe', $this->resetUrl($notifiable))
            ->line("Ce lien est valable {$minutes} minutes et ne peut servir qu'une seule fois.")
            ->line('Votre code de double authentification restera demandé à la connexion.')
            ->line("Si vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe actuel reste valable.")
            ->salutation('Cordialement,');
    }

    private function resetUrl(User $notifiable): string
    {
        return route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
