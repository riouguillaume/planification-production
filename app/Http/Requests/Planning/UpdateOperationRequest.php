<?php

namespace App\Http\Requests\Planning;

use App\Models\Machine;
use App\Models\Operation;
use App\Models\Person;
use App\Rules\MultiLineText;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Modification de la période d'une opération : étirement, déplacement ou
 * saisie dans la fenêtre « Opération » (E4, E10, LD3 à LD5 ; conception des
 * lots D et E, § 3). Tous les rôles y ont droit (G1, D-17).
 *
 * - end > start : une opération dure au moins une demi-journée (D-4, D-7) ;
 * - end - start <= 730 demi-journées (G7, LD3) ;
 * - version affichée exigée (concurrence optimiste, LD8) ;
 * - lot E (LE1) : people et machines facultatifs, listes d'identifiants
 *   entiers, distincts et existants. Absents : affectations inchangées ;
 *   liste vide : toutes retirées. Les erreurs sont rattachées à la liste
 *   (clés « people » et « machines »), pas à ses éléments. L'existence est
 *   revérifiée sous verrou par UpdateOperation (ressource supprimée entre
 *   la validation et l'écriture) ;
 * - commentaire (LG1) : texte libre facultatif, sur plusieurs lignes. Absent :
 *   inchangé (étirement, déplacement) ; vide : retiré. Conservé en texte brut :
 *   l'échappement se fait à l'affichage (JSON, puis Vue).
 */
class UpdateOperationRequest extends FormRequest
{
    public const END_BEFORE_START_MESSAGE = 'La fin doit être postérieure au début.';

    public const TOO_LONG_MESSAGE = "Une opération ne peut pas durer plus d'un an (730 demi-journées).";

    public const INVALID_PEOPLE_MESSAGE = 'La liste des personnes contient une valeur invalide.';

    public const DUPLICATE_PEOPLE_MESSAGE = 'La liste des personnes contient une personne en double.';

    public const MISSING_PEOPLE_MESSAGE = "Une personne sélectionnée n'existe plus.";

    public const INACTIVE_PEOPLE_MESSAGE = 'Une personne ajoutée est inactive : elle ne peut plus être affectée.';

    public const INVALID_MACHINES_MESSAGE = 'La liste des machines contient une valeur invalide.';

    public const DUPLICATE_MACHINES_MESSAGE = 'La liste des machines contient une machine en double.';

    public const MISSING_MACHINES_MESSAGE = "Une machine sélectionnée n'existe plus.";

    /**
     * Nombre maximal d'identifiants par liste : borne technique contre une
     * requête démesurée, sans portée métier (choix par défaut du lot E).
     */
    public const MAX_ASSIGNED = 200;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sauts de ligne ramenés à « \n » : un saut compte pour un caractère,
     * dans le navigateur comme ici.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('comment'))) {
            $this->merge(['comment' => str_replace(["\r\n", "\r"], "\n", $this->input('comment'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'start' => OperationPeriodRules::halfDay(),
            'end' => [...OperationPeriodRules::halfDay(), $this->periodRule()],
            'version' => VersionRequest::versionRules(),
            'comment' => ['sometimes', 'bail', 'nullable', 'string', 'max:'.Operation::COMMENT_MAX_LENGTH, new MultiLineText],
            'people' => $this->assignmentRules(Person::class, self::INVALID_PEOPLE_MESSAGE, self::DUPLICATE_PEOPLE_MESSAGE, self::MISSING_PEOPLE_MESSAGE),
            'machines' => $this->assignmentRules(Machine::class, self::INVALID_MACHINES_MESSAGE, self::DUPLICATE_MACHINES_MESSAGE, self::MISSING_MACHINES_MESSAGE),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...OperationPeriodRules::attributes(),
            'comment' => 'commentaire',
            'people' => 'personnes',
            'machines' => 'machines',
        ];
    }

    public function start(): int
    {
        return (int) $this->validated('start');
    }

    public function end(): int
    {
        return (int) $this->validated('end');
    }

    public function displayedVersion(): int
    {
        return (int) $this->validated('version');
    }

    /**
     * Commentaire demandé : null si le champ est absent (inchangé), chaîne
     * vide s'il est vidé (retiré).
     */
    public function comment(): ?string
    {
        $data = $this->validated();

        return array_key_exists('comment', $data) ? (string) $data['comment'] : null;
    }

    /**
     * Personnes demandées, ou null si la liste est absente (inchangées).
     *
     * @return list<int>|null
     */
    public function peopleIds(): ?array
    {
        return $this->assignedIds('people');
    }

    /**
     * Machines demandées, ou null si la liste est absente (inchangées).
     *
     * @return list<int>|null
     */
    public function machineIds(): ?array
    {
        return $this->assignedIds('machines');
    }

    /**
     * @return list<int>|null
     */
    private function assignedIds(string $key): ?array
    {
        $ids = $this->validated($key);

        return is_array($ids) ? array_values(array_map(intval(...), $ids)) : null;
    }

    /**
     * Liste facultative d'identifiants entiers, distincts et existants,
     * contrôlée en une seule requête quelle que soit sa longueur.
     *
     * @param  class-string<Model>  $model
     * @return array<int, mixed>
     */
    private function assignmentRules(string $model, string $invalid, string $duplicate, string $missing): array
    {
        return ['sometimes', 'bail', 'array', 'list', 'max:'.self::MAX_ASSIGNED, function (string $attribute, mixed $value, Closure $fail) use ($model, $invalid, $duplicate, $missing): void {
            $ids = [];

            foreach ($value as $item) {
                $id = is_bool($item) ? false : filter_var($item, FILTER_VALIDATE_INT);

                if ($id === false || $id < 1) {
                    $fail($invalid);

                    return;
                }

                $ids[] = $id;
            }

            if (count(array_unique($ids)) !== count($ids)) {
                $fail($duplicate);

                return;
            }

            if ($ids !== [] && $model::query()->whereKey($ids)->count() !== count($ids)) {
                $fail($missing);
            }
        }];
    }

    /**
     * Fin postérieure au début et durée maximale, contrôlées seulement si
     * le début est lui-même un entier (sinon son erreur suffit).
     */
    private function periodRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $start = $this->input('start');

            if (filter_var($start, FILTER_VALIDATE_INT) === false) {
                return;
            }

            $duration = (int) $value - (int) $start;

            if ($duration <= 0) {
                $fail(self::END_BEFORE_START_MESSAGE);
            } elseif ($duration > Operation::MAX_HALF_DAYS) {
                $fail(self::TOO_LONG_MESSAGE);
            }
        };
    }
}
