<?php

namespace App\Services\Altior;

use Illuminate\Support\Str;
use Normalizer;

/**
 * Textes de l'export Altior (spécification 003, I4, R1, R6, R7).
 */
final class AltiorText
{
    /**
     * Clé de comparaison : casse, accents et tous les espaces ignorés, y
     * compris à l'intérieur (R7). La ponctuation reste significative. « œ » et
     * « ß » valent « oe » et « ss », comme dans la base (index UNIQUE).
     */
    public static function key(string $text): string
    {
        $decomposed = Normalizer::normalize($text, Normalizer::FORM_KD) ?: $text;

        $key = mb_strtolower((string) preg_replace('/[\p{M}\p{Z}\p{C}]+/u', '', $decomposed));

        return strtr($key, ['œ' => 'oe', 'ß' => 'ss']);
    }

    /**
     * Un libellé (en-tête, nom de feuille) correspond-il à cette clé ? Un texte
     * long est écarté sans être normalisé : la forme KD peut le multiplier par 18.
     */
    public static function matches(string $text, string $key): bool
    {
        return strlen($text) <= 400 && self::key($text) === $key;
    }

    /**
     * Texte sur une ligne : retours et tabulations remplacés par une espace,
     * caractères invisibles retirés, espaces de bord retirés ; null si vide.
     */
    public static function clean(string $text): ?string
    {
        $text = (string) preg_replace('/[\r\n\t\x{0B}\x{0C}\x{85}\x{2028}\x{2029}]+/u', ' ', $text);
        $text = Str::trim((string) preg_replace('/[\p{Cc}\p{Cf}]+/u', '', $text));

        return $text === '' ? null : $text;
    }
}
