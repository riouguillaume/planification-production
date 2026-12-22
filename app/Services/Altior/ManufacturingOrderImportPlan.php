<?php

namespace App\Services\Altior;

use App\Models\ManufacturingOrder;

/**
 * Rapprochement d'un export avec les OF existants (spécification 003, I4 à
 * I6, R7 à R11, Q2), sans aucune écriture.
 *
 * - `updates` porte des OF dont les nouvelles valeurs sont posées mais non
 *   enregistrées ; ni le numéro ni l'état terminé n'y changent jamais ;
 * - un OF absent du fichier n'apparaît nulle part.
 */
final readonly class ManufacturingOrderImportPlan
{
    /**
     * @param  list<AltiorOrder>  $creations
     * @param  list<ManufacturingOrder>  $updates
     * @param  list<IgnoredLine>  $ignored
     */
    private function __construct(
        public array $creations,
        public array $updates,
        public int $unchanged,
        public array $ignored,
    ) {}

    public static function for(AltiorExport $export): self
    {
        $existing = ManufacturingOrder::query()->get()
            ->groupBy(fn (ManufacturingOrder $order): string => AltiorText::key($order->number));
        $creations = [];
        $updates = [];
        $unchanged = 0;
        $ignored = $export->ignored;

        foreach ($export->orders as $imported) {
            $matches = $existing->get(AltiorText::key($imported->number));

            if ($matches === null) {
                $creations[] = $imported;
            } elseif ($matches->count() > 1) {
                $ignored[] = new IgnoredLine($imported->line, $imported->number, 'Plusieurs OF correspondent à cette référence');
            } else {
                $order = $matches->first()->fill($imported->details());

                if ($order->isDirty()) {
                    $updates[] = $order;
                } else {
                    $unchanged++;
                }
            }
        }

        usort($ignored, fn (IgnoredLine $a, IgnoredLine $b): int => $a->line <=> $b->line);

        return new self($creations, $updates, $unchanged, $ignored);
    }
}
