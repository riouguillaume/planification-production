<?php

namespace App\Enums;

/**
 * Palette fermée des couleurs de types d'opérations (DESIGN_SYSTEM.md § 7,
 * E16 bis), dans l'ordre du design system. Les valeurs sont stockées dans
 * operation_types.color et ne doivent pas être traduites ; la liste est
 * reprise par la contrainte operation_types_color_check.
 *
 * Les codes de couleur et la couleur du texte sont déclarés dans
 * resources/css/app.css (classes couleur-operation-*) : aucun style en
 * ligne (CSP, ADR 0008).
 */
enum OperationColor: string
{
    case Blue = 'blue';
    case Green = 'green';
    case Pink = 'pink';
    case SkyBlue = 'sky_blue';
    case Yellow = 'yellow';
    case Purple = 'purple';
    case Teal = 'teal';
    case Gray = 'gray';

    public function label(): string
    {
        return match ($this) {
            self::Blue => 'Bleu',
            self::Green => 'Vert',
            self::Pink => 'Rose',
            self::SkyBlue => 'Bleu ciel',
            self::Yellow => 'Jaune',
            self::Purple => 'Violet',
            self::Teal => 'Turquoise',
            self::Gray => 'Gris',
        };
    }

    /**
     * Classe CSS donnant le fond et la couleur du texte (app.css).
     */
    public function cssClass(): string
    {
        return 'couleur-operation-'.str_replace('_', '-', $this->value);
    }
}
