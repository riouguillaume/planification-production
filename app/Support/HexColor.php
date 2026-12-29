<?php

namespace App\Support;

use App\Enums\OperationColor;

/**
 * Couleur « #RRGGBB » d'un type d'opération (ADR 0016) : forme stockée, nom
 * affiché et couleur du texte à poser dessus.
 *
 * Même calcul de contraste côté navigateur : resources/js/planning/colors.js
 * (mêmes valeurs de référence dans les deux tests).
 */
final class HexColor
{
    /** Forme stockée : six chiffres hexadécimaux, en majuscules. */
    public const PATTERN = '/\A#[0-9A-F]{6}\z/';

    /**
     * « a1b2c3 » ou « #a1b2c3 » donne « #A1B2C3 » ; toute autre saisie est
     * rendue telle quelle, à refuser par la validation.
     */
    public static function normalize(string $value): string
    {
        return preg_match('/\A#?([0-9a-f]{6})\z/i', trim($value), $matches) === 1
            ? '#'.strtoupper($matches[1])
            : $value;
    }

    /** Nom de la teinte prédéfinie, sinon le code. */
    public static function label(string $color): string
    {
        return OperationColor::tryFrom($color)?->label() ?? $color;
    }

    /**
     * Vrai si le noir se lit mieux que le blanc sur ce fond (contraste
     * WCAG 2). Le meilleur des deux atteint toujours au moins 4,58 pour 1.
     */
    public static function needsDarkText(string $color): bool
    {
        $luminance = self::luminance($color);

        return ($luminance + 0.05) / 0.05 > 1.05 / ($luminance + 0.05);
    }

    /** Teinte claire de la couleur (20 % sur fond blanc), pour un fond imprimé. */
    public static function tint(string $color): string
    {
        $channels = array_map(
            fn (string $pair): int => (int) round(255 - (255 - hexdec($pair)) * 0.2),
            str_split(ltrim($color, '#'), 2),
        );

        return sprintf('#%02X%02X%02X', ...$channels);
    }

    private static function luminance(string $color): float
    {
        [$red, $green, $blue] = array_map(function (string $pair): float {
            $channel = hexdec($pair) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($color, '#'), 2));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}
