<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Vérification du mot de passe d'un compte déjà connecté (S4 de SECURITY.md) :
 * confirmation avant une action d'administration, changement de mot de passe,
 * suppression d'un compte. Une session volée ne doit pas permettre de le
 * deviner.
 *
 * - Limite par compte, commune aux trois usages et quelle que soit l'adresse
 *   IP : 10 échecs en 15 minutes, puis refus même du bon mot de passe jusqu'à
 *   la fin de la fenêtre, qui démarre au premier essai. S'ajoute à la limite
 *   de 6 envois par minute des routes. Un succès ne remet pas le compteur à
 *   zéro : le titulaire n'offre pas de nouveaux essais à un intrus.
 * - Chaque échec est journalisé, sans auteur (il n'est pas prouvé) et sans la
 *   valeur saisie ; le blocage l'est une fois par fenêtre.
 */
class CurrentPasswordVerifier
{
    public const MAX_FAILURES = 10;

    public const DECAY_SECONDS = 900;

    // Origines, traduites dans lang/fr/audit.php.
    public const CONFIRMATION = 'password_confirmation';

    public const CHANGE = 'password_change';

    public const ACCOUNT_REMOVAL = 'account_removal';

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly AuditLogger $logger,
    ) {}

    /**
     * @param  string  $field  champ du formulaire qui porte le message de blocage
     *
     * @throws ValidationException compte temporairement bloqué
     */
    public function verify(User $user, #[\SensitiveParameter] ?string $password, string $source, string $field): bool
    {
        if ($password === null || $password === '') {
            return false;
        }

        $key = self::key($user);

        // Compté avant la vérification : des envois simultanés ne contournent
        // pas la limite (quelques essais de plus au pire, au changement de
        // fenêtre). L'essai est rendu si le mot de passe est bon.
        if ($this->limiter->tooManyAttempts($key, self::MAX_FAILURES)
            || $this->limiter->hit($key, self::DECAY_SECONDS) > self::MAX_FAILURES) {
            $this->refuseLocked($user, $key, $field);
        }

        if (Hash::check($password, (string) $user->getAuthPassword())) {
            $this->limiter->decrement($key, self::DECAY_SECONDS);

            return true;
        }

        $this->logger->record(AuditEvent::PasswordCheckFailed, null, $user, ['source' => $source]);

        return false;
    }

    public static function key(User $user): string
    {
        return 'current-password|'.$user->getKey();
    }

    private function refuseLocked(User $user, string $key, string $field): never
    {
        $seconds = max(1, $this->limiter->availableIn($key));
        $minutes = (int) ceil($seconds / 60);

        $this->logger->recordLockout($key, $seconds, $user, 'current_password');

        throw ValidationException::withMessages([
            $field => "Trop d'essais de mot de passe. Réessayez dans {$minutes} ".($minutes > 1 ? 'minutes' : 'minute').'.',
        ]);
    }
}
