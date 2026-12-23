<?php

namespace Database\Seeders;

use App\Enums\OperationColor;
use App\Models\Machine;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\Person;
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
 *   10 opérations dans la même fenêtre ;
 * - lot E (E-11) : 30 personnes (« Volume Personne 01 » à « 30 ») et
 *   20 machines (VOL-M01 à VOL-M20), reprises si elles existent déjà ;
 *   chaque opération du jeu reçoit en moyenne 2 affectations, selon un
 *   cycle de trois (2 personnes et 1 machine, 1 personne, 1 personne et
 *   1 machine), ce qui produit des doubles affectations (LE4).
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

    public const PEOPLE = 30;

    public const MACHINES = 20;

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
            $orderIds = [];

            foreach ($this->orders($w) as $data) {
                $position += ManufacturingOrder::POSITION_STEP;

                $order = new ManufacturingOrder(['number' => $data['number'], 'description' => $data['description']]);
                $order->position = $position;
                $order->completed_at = $data['completed'] ? now() : null;
                $order->save();
                $orderIds[] = $order->id;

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

            $this->assign($orderIds);
        });
    }

    /**
     * Affectations des opérations du jeu (lot E, E-11) : en moyenne 2 par
     * opération, réparties en tourniquet sur les 30 personnes et les
     * 20 machines.
     *
     * @param  list<int>  $orderIds
     */
    private function assign(array $orderIds): void
    {
        $people = $this->people();
        $machines = $this->machines();
        $operationIds = Operation::query()->whereIn('manufacturing_order_id', $orderIds)->orderBy('id')->pluck('id');

        $personRows = [];
        $machineRows = [];
        $p = 0;
        $m = 0;

        foreach ($operationIds as $i => $operationId) {
            [$personCount, $machineCount] = match ($i % 3) {
                0 => [2, 1],
                1 => [1, 0],
                default => [1, 1],
            };

            for ($k = 0; $k < $personCount; $k++) {
                $personRows[] = ['operation_id' => $operationId, 'person_id' => $people[$p++ % count($people)]];
            }

            for ($k = 0; $k < $machineCount; $k++) {
                $machineRows[] = ['operation_id' => $operationId, 'machine_id' => $machines[$m++ % count($machines)]];
            }
        }

        foreach (array_chunk($personRows, 500) as $chunk) {
            DB::table('operation_person')->insert($chunk);
        }

        foreach (array_chunk($machineRows, 500) as $chunk) {
            DB::table('machine_operation')->insert($chunk);
        }
    }

    /**
     * @return list<int>
     */
    private function people(): array
    {
        $ids = [];
        for ($n = 1; $n <= self::PEOPLE; $n++) {
            $ids[] = Person::query()->firstOrCreate(['last_name' => 'Volume', 'first_name' => sprintf('Personne %02d', $n)])->id;
        }

        return $ids;
    }

    /**
     * @return list<int>
     */
    private function machines(): array
    {
        $ids = [];
        for ($n = 1; $n <= self::MACHINES; $n++) {
            $ids[] = Machine::query()->firstOrCreate(
                ['name' => sprintf('VOL-M%02d', $n)],
                ['description' => "Machine de volume n° {$n}"],
            )->id;
        }

        return $ids;
    }

    /**
     * OF du jeu, dans l'ordre naturel des numéros (zéros de tête : VOL-001
     * à VOL-180 se suivent). Opérations en [début, fin[ de demi-journées,
     * relatives au lundi matin W de la semaine courante, sur les
     * quatre semaines [W, W + 56[. La vue « Mois » n'affiche toutes les
     * opérations que si ces semaines tombent dans un même mois.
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
            $base = $w - 2 + $shift + $group * 11;
            $operations[] = [$base, $base + 10];
            $operations[] = [$base + 2, $base + 8];
            $operations[] = [$base + 4, $group === 4 ? $base + 20 : $base + 11];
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
            $start = $w + $shift + $i * 5;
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
