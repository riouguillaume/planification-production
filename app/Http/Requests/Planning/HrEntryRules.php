<?php

namespace App\Http\Requests\Planning;

/**
 * Messages et libellés communs à la création et à la modification d'une
 * entrée RH (section 21, LK3, LK4).
 */
final class HrEntryRules
{
    public const UNAVAILABLE_CATEGORY_MESSAGE = "Cette catégorie RH n'existe plus ou est archivée : choisissez une autre catégorie.";

    public const UNAVAILABLE_PERSON_MESSAGE = "Cette personne n'existe plus ou est inactive : choisissez une autre personne.";

    public const TOO_LONG_MESSAGE = "Une entrée RH ne peut pas durer plus d'un an (730 demi-journées).";

    /**
     * L'existence et l'état de la catégorie sont contrôlés sous verrou par
     * l'action (HrEntryGuard).
     *
     * @return array<string, array<int, mixed>>
     */
    public static function categoryAndPeriod(mixed $start): array
    {
        return [
            'hr_category_id' => ['bail', 'required', 'integer', 'min:1'],
            'start' => OperationPeriodRules::halfDay(),
            'end' => [...OperationPeriodRules::halfDay(), OperationPeriodRules::endAfterStart($start, self::TOO_LONG_MESSAGE)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            ...OperationPeriodRules::attributes(),
            'person_id' => 'personne',
            'hr_category_id' => 'catégorie',
        ];
    }
}
