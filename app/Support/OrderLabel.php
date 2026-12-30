<?php

namespace App\Support;

use Normalizer;

/**
 * Libellé « numéro d'OF · client · intitulé » (LE3, LP3), sans répéter un
 * client déjà cité dans l'intitulé.
 *
 * Même règle côté navigateur : resources/js/planning/orderLabel.js (mêmes
 * cas de référence dans les deux tests).
 */
final class OrderLabel
{
    /**
     * Segments à afficher après le numéro : client, puis intitulé.
     *
     * @return list<string>
     */
    public static function details(?string $customer, ?string $description): array
    {
        $repeated = str_contains(self::comparable($description), self::comparable($customer));

        return array_values(array_filter([$repeated ? null : $customer, $description], filled(...)));
    }

    /** Minuscules, sans accent, espaces réduits à un seul. */
    private static function comparable(?string $text): string
    {
        $letters = preg_replace('/\p{M}/u', '', (string) Normalizer::normalize((string) $text, Normalizer::FORM_D));

        return trim((string) preg_replace('/[\s\p{Z}]+/u', ' ', mb_strtolower((string) $letters)));
    }
}
