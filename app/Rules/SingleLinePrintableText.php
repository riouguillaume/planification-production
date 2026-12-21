<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Texte imprimable sur une seule ligne (QA12, réponse O4) : refuse les
 * caractères de contrôle (catégorie Unicode Cc : retour à la ligne,
 * tabulation...) et les caractères invisibles de mise en forme (Cf : espace
 * de largeur nulle, marques de direction...), ainsi qu'un texte qui n'est
 * pas de l'UTF-8 valide.
 */
class SingleLinePrintableText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (! mb_check_encoding($value, 'UTF-8') || preg_match('/[\p{Cc}\p{Cf}]/u', $value) !== 0) {
            $fail('Le champ :attribute ne doit contenir que des caractères imprimables, sur une seule ligne.');
        }
    }
}
