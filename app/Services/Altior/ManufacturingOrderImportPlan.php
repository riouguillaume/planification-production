<?php

namespace App\Services\Altior;

use App\Models\ManufacturingOrder;
use Illuminate\Database\Eloquent\Builder;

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
     * @param  list<ManufacturingOrder>  $unchanged
     * @param  list<IgnoredLine>  $ignored
     */
    private function __construct(
        public array $creations,
        public array $updates,
        public array $unchanged,
        public array $ignored,
        private string $fileHash,
    ) {}

    /**
     * @param  bool  $lock  verrouille les OF lus, dans une transaction
     */
    public static function for(AltiorExport $export, bool $lock = false): self
    {
        $existing = ManufacturingOrder::query()
            ->inDisplayOrder()
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->get()
            ->groupBy(fn (ManufacturingOrder $order): string => AltiorText::key($order->number));
        $creations = [];
        $updates = [];
        $unchanged = [];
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
                    $unchanged[] = $order;
                }
            }
        }

        usort($ignored, fn (IgnoredLine $a, IgnoredLine $b): int => $a->line <=> $b->line);

        return new self($creations, $updates, $unchanged, $ignored, $export->fileHash);
    }

    public function changesSomething(): bool
    {
        return $this->creations !== [] || $this->updates !== [];
    }

    /**
     * Empreinte du fichier, de tout ce que l'import écrirait et de la version
     * de chaque OF présent dans le fichier, même inchangé : elle change dès que l'aperçu n'est plus exact (R14).
     */
    public function fingerprint(): string
    {
        return hash('sha256', serialize([
            $this->fileHash,
            array_map(fn (AltiorOrder $order): array => [$order->number, $order->details()], $this->creations),
            array_map(fn (ManufacturingOrder $order): array => [$order->id, $order->version, $order->getDirty()], $this->updates),
            array_map(fn (ManufacturingOrder $order): array => [$order->id, $order->version], $this->unchanged),
            array_map(fn (IgnoredLine $ignored): array => [$ignored->line, $ignored->reason], $this->ignored),
        ]));
    }
}
