<?php

namespace App\Enums;

/**
 * Teintes prédéfinies des types d'opérations (DESIGN_SYSTEM.md § 7, E16 bis,
 * ADR 0016), dans l'ordre du formulaire. La valeur est la couleur stockée
 * dans operation_types.color, qui admet aussi toute autre couleur #RRGGBB.
 *
 * Changer une teinte ici ne change pas les types qui l'utilisent déjà : il
 * faut alors une migration.
 */
enum OperationColor: string
{
    case Blue = '#0072B2';
    case Green = '#009E73';
    case Pink = '#CC79A7';
    case SkyBlue = '#56B4E9';
    case Yellow = '#F0E442';
    case Purple = '#6A4C93';
    case Teal = '#00798C';
    case Gray = '#6B7280';
    case NightPurple = '#2C095C';
    case BrightBlue = '#2828FB';
    case LightBlueGray = '#AEB6CE';
    case Magenta = '#DF00C1';
    case Plum = '#6A0D42';
    case Carmine = '#B62F45';
    case PalePink = '#F6DBD3';
    case Bronze = '#776505';
    case Apricot = '#F4BD6F';
    case AppleGreen = '#5F9E0A';
    case FirGreen = '#1A5F2B';
    case SageGreen = '#A7BB9C';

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
            self::NightPurple => 'Violet nuit',
            self::BrightBlue => 'Bleu vif',
            self::LightBlueGray => 'Bleu-gris clair',
            self::Magenta => 'Magenta',
            self::Plum => 'Prune',
            self::Carmine => 'Carmin',
            self::PalePink => 'Rose pâle',
            self::Bronze => 'Bronze',
            self::Apricot => 'Abricot',
            self::AppleGreen => 'Vert pomme',
            self::FirGreen => 'Vert sapin',
            self::SageGreen => 'Vert sauge',
        };
    }
}
