<?php

namespace Database\Seeders;

use App\Enums\OperationColor;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Services\Planning\ManufacturingOrderPositions;
use App\Support\HalfDay;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Jeu de volume pour la mesure des temps d'affichage de la frise
 * (spécification 002, C-43 ; conception du lot C, § 5).
 *
 * - 80 OF non terminés (VOL-001 à VOL-080), dont 8 sans opération ; les 72
 *   autres portent 15 opérations chacun dans la fenêtre d'ouverture
 *   (1 080 opérations visibles), en cinq groupes de trois opérations qui se
 *   chevauchent sur trois niveaux, avec des débordements à gauche et à
 *   droite de la fenêtre ;
 * - 80 OF terminés (VOL-101 à VOL-180), masqués par défaut, portant chacun
 *   10 opérations dans la même fenêtre.
 *
 * Comme PlanningDemoSeeder : refusé par le code hors des environnements
 * local et testing (LC12), non appelé par DatabaseSeeder (lancement
 * explicite « php artisan db:seed --class=PlanningVolumeSeeder »), aucune
 * donnée existante modifiée ni supprimée, second chargement refusé.
 */
class PlanningVolumeSeeder extends Seeder
{
    public const OPEN_ORDERS = 80;

    public const OPEN_ORDERS_WITHOUT_OPERATIONS = 8;

    public const OPERATIONS_PER_OPEN_ORDER = 15;

    public const COMPLETED_ORDERS = 80;

    public const OPERATIONS_PER_COMPLETED_ORDER = 10;

    /**
     * Types créés seulement s'il n'existe aucun type actif.
     *
     * @var array<string, OperationColor>
     */
    private const DEFAULT_TYPES = [
        'Usinage' => OperationColor::Blue,
        'Soudage' => OperationColor::Green,
        'Contrôle' => OperationColor::Yellow,
        'Peinture' => OperationColor::Purple,
    ];

    public function __construct(private readonly ManufacturingOrderPositions $positions) {}

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Données de volume interdites hors local et test.');
        }

        if (ManufacturingOrder::query()->where('number', 'like', 'VOL-%')->exists()) {
            throw new RuntimeException('Données de volume déjà chargées (OF « VOL-… » existants).');
        }

        $w = HalfDay::currentWeekStart();

        DB::transaction(function () use ($w): void {
            $types = $this->operationTypes();
            $position = $this->positions->endOfList() - ManufacturingOrder::POSITION_STEP;
            $operations = [];

            foreach ($this->orders($w) as $data) {
                $position += ManufacturingOrder::POSITION_STEP;

                $order = new ManufacturingOrder(['number' => $data['number'], 'description' => $data['description']]);
                $order->position = $position;
                $order->completed_at = $data['completed'] ? now() : null;
                $order->save();

                foreach ($data['operations'] as $i => [$start, $end]) {
                    $operations[] = [
                        'manufacturing_order_id' => $order->id,
                        'operation_type_id' => $types[$i % count($types)],
                        'start_half_day' => $start,
                        'end_half_day' => $end,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            // Insertion groupée (requêtes préparées) : environ 1 900 lignes.
            foreach (array_chunk($operations, 500) as $chunk) {
                Operation::query()->insert($chunk);
            }
        });
    }

    /**
     * OF du jeu, dans l'ordre naturel des numéros (zéros de tête : VOL-001
     * à VOL-180 se suivent). Opérations en [début, fin[ de demi-journées,
     * relatives au lundi matin W de la semaine courante ; la fenêtre
     * affichée à l'ouverture est [W, W + 70[.
     *
     * @return list<array{number: string, description: string, completed: bool, operations: list<array{int, int}>}>
     */
    private function orders(int $w): array
    {
        $orders = [];

        for ($n = 1; $n <= self::OPEN_ORDERS; $n++) {
            // Un OF sur dix sans opération : 8 sur 80.
            $withoutOperations = $n % 10 === 0;

            $orders[] = [
                'number' => sprintf('VOL-%03d', $n),
                'description' => "Pièce de volume n° {$n} : usinage, soudure et contrôle",
                'completed' => false,
                'operations' => $withoutOperations ? [] : $this->openOrderOperations($w, $n % 7),
            ];
        }

        for ($n = 1; $n <= self::COMPLETED_ORDERS; $n++) {
            $orders[] = [
                'number' => sprintf('VOL-%03d', 100 + $n),
                'description' => "Pièce terminée n° {$n}",
                'completed' => true,
                'operations' => $this->completedOrderOperations($w, $n % 5),
            ];
        }

        return $orders;
    }

    /**
     * 15 opérations en cinq groupes de trois qui se chevauchent (trois
     * pistes) ; décalage de 0 à 6 demi-journées selon l'OF. Le premier
     * groupe commence avant la fenêtre (débordement à gauche si le
     * décalage est inférieur à 2), la dernière opération finit après
     * (débordement à droite). Toutes recoupent la fenêtre.
     *
     * @return list<array{int, int}>
     */
    private function openOrderOperations(int $w, int $shift): array
    {
        $operations = [];

        for ($group = 0; $group < 5; $group++) {
            $base = $w - 2 + $shift + $group * 14;
            $operations[] = [$base, $base + 10];
            $operations[] = [$base + 2, $base + 8];
            $operations[] = [$base + 4, $group === 4 ? $base + 20 : $base + 12];
        }

        return $operations;
    }

    /**
     * 10 opérations successives de 4 demi-journées, dans la fenêtre.
     *
     * @return list<array{int, int}>
     */
    private function completedOrderOperations(int $w, int $shift): array
    {
        $operations = [];

        for ($i = 0; $i < self::OPERATIONS_PER_COMPLETED_ORDER; $i++) {
            $start = $w + $shift + $i * 6;
            $operations[] = [$start, $start + 4];
        }

        return $operations;
    }

    /**
     * Identifiants des types utilisés : les types actifs existants, sinon
     * des types créés (ou repris s'ils existent, archivés compris).
     *
     * @return list<int>
     */
    private function operationTypes(): array
    {
        $active = OperationType::query()->active()->orderBy('id')->limit(4)->pluck('id')->all();
        if ($active !== []) {
            return $active;
        }

        $ids = [];
        foreach (self::DEFAULT_TYPES as $name => $color) {
            $ids[] = OperationType::query()->firstOrCreate(['name' => $name], ['color' => $color])->id;
        }

        return $ids;
    }
}
