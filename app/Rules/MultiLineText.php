<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Texte libre sur plusieurs lignes (LG1) : refuse les caractères de contrôle
 * (catégorie Unicode Cc) autres que le saut de ligne et la tabulation, ainsi
 * qu'un texte qui n'est pas de l'UTF-8 valide. Contrairement à
 * SingleLinePrintableText, les caractères de mise en forme (Cf) sont admis :
 * les émojis composés en contiennent.
 */
class MultiLineText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (! mb_check_encoding($value, 'UTF-8') || preg_match('/[^\P{Cc}\n\t]/u', $value) !== 0) {
            $fail('Le champ :attribute contient des caractères non autorisés.');
        }
    }
}
