<?php

namespace App\Rules;

use App\Models\User;
use App\Services\CurrentPasswordVerifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Mot de passe du compte connecté, avec limite des échecs et journal
 * (CurrentPasswordVerifier). Remplace la règle « current_password » de Laravel,
 * qui ne fait ni l'un ni l'autre.
 */
class CurrentPassword implements ValidationRule
{
    /**
     * @param  string  $source  origine journalisée (constantes de CurrentPasswordVerifier)
     * @param  string  $message  message d'un mot de passe erroné (clé de traduction)
     */
    public function __construct(
        public readonly string $source,
        private readonly string $message = 'validation.current_password',
    ) {}

    public function validate(string $attribute, #[\SensitiveParameter] mixed $value, Closure $fail): void
    {
        $user = Auth::guard('web')->user();

        try {
            if (! $user instanceof User
                || ! is_string($value)
                || ! app(CurrentPasswordVerifier::class)->verify($user, $value, $this->source, $attribute)) {
                $fail($this->message)->translate();
            }
        } catch (ValidationException $locked) {
            // Message rendu avec les autres erreurs du formulaire.
            $fail($locked->errors()[$attribute][0]);
        }
    }
}
