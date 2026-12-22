<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Exceptions\ManufacturingOrderImportChanged;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Services\Altior\AltiorExport;
use App\Services\Altior\AltiorFileRefused;
use App\Services\Altior\ManufacturingOrderImportPlan;
use App\Services\AuditLogger;
use App\Services\Planning\ManufacturingOrderPositions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Import confirmé d'un export Altior (spécification 003, lot 3).
 *
 * - Tous les OF sont verrouillés, puis le rapprochement est refait : rien
 *   n'est écrit s'il diffère de l'aperçu confirmé (R14, R15).
 * - Tout ou rien, dans une transaction (R13).
 * - Seuls la description, le client et le délai d'un OF existant sont écrits :
 *   ni son numéro (R8), ni son état terminé (R11), ni sa position. Un OF
 *   absent du fichier n'est jamais écrit (I5).
 * - OF créés en fin de liste, dans l'ordre du fichier (R12).
 * - Une seule entrée de journal, avec des nombres seulement (R19) ; aucune si
 *   l'import ne change rien (R20).
 */
class ImportManufacturingOrders
{
    /**
     * Tentatives de la transaction : un interblocage avec une autre écriture
     * de l'ordre est rejoué.
     */
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly AuditLogger $logger,
        private readonly ManufacturingOrderPositions $positions,
    ) {}

    /**
     * @param  string  $fingerprint  empreinte de l'aperçu confirmé
     *
     * @throws ManufacturingOrderImportChanged
     * @throws AltiorFileRefused
     */
    public function __invoke(AltiorExport $export, string $fingerprint, User $actor): ManufacturingOrderImportPlan
    {
        return DB::transaction(function () use ($export, $fingerprint, $actor): ManufacturingOrderImportPlan {
            // Verrou de toutes les lignes d'abord : le rapprochement lit
            // ensuite un état que personne ne peut plus modifier.
            $position = $this->positions->endOfList();
            $plan = ManufacturingOrderImportPlan::for($export, lock: true);

            if (! hash_equals($plan->fingerprint(), $fingerprint)) {
                throw new ManufacturingOrderImportChanged($plan);
            }

            $this->write($plan, $position);

            if ($plan->changesSomething()) {
                $this->logger->record(AuditEvent::ManufacturingOrdersImported, $actor, null, [
                    'created' => count($plan->creations),
                    'updated' => count($plan->updates),
                    'unchanged' => count($plan->unchanged),
                    'ignored' => count($plan->ignored),
                ]);
            }

            return $plan;
        }, self::ATTEMPTS);
    }

    private function write(ManufacturingOrderImportPlan $plan, int $position): void
    {
        foreach ($plan->updates as $order) {
            $order->version++;
            $order->save();
        }

        foreach ($plan->creations as $imported) {
            $order = new ManufacturingOrder(['number' => $imported->number, ...$imported->details()]);
            $order->position = $position;

            try {
                $order->save();
            } catch (UniqueConstraintViolationException) {
                // Référence que l'appariement distingue mais que la base tient
                // pour égale à une autre (caractères rares) : tout est annulé.
                throw new AltiorFileRefused("Ligne {$imported->line} : la référence « {$imported->number} » est trop proche de celle d'un autre OF pour être distinguée. Rien n'a été importé.");
            }

            $position += ManufacturingOrder::POSITION_STEP;
        }
    }
}
