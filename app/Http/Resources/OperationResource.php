<?php

namespace App\Http\Resources;

use App\Models\Operation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'une opération sur la frise (conception du lot C,
 * § 3.2 ; lots D et E, § 2) : demi-journées réelles, end exclusif, version
 * pour la concurrence optimiste (LD8), identifiants triés des personnes et
 * des machines affectées (lot E, LE1). Partagée par la lecture de la
 * fenêtre et les actions sur les opérations.
 *
 * La lecture de la fenêtre charge les affectations à l'avance (deux
 * requêtes pour toutes les opérations) ; une opération isolée (réponse
 * d'une action, refus « stale ») les lit à la demande.
 *
 * @mixin Operation
 */
class OperationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'manufacturing_order_id' => $this->manufacturing_order_id,
            'operation_type_id' => $this->operation_type_id,
            'start' => $this->start_half_day,
            'end' => $this->end_half_day,
            'version' => $this->version,
            'people' => $this->sortedIds($this->resource->people),
            'machines' => $this->sortedIds($this->resource->machines),
        ];
    }

    /**
     * @param  iterable<int, Model>  $models
     * @return list<int>
     */
    private function sortedIds(iterable $models): array
    {
        return collect($models)->map(fn (Model $model): int => (int) $model->getKey())->sort()->values()->all();
    }
}
