<?php

namespace App\Http\Resources;

use App\Services\Altior\IgnoredLine;
use App\Services\Altior\ManufacturingOrderImportPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Aperçu d'un import (spécification 003, I6). `fingerprint` est renvoyée à la
 * confirmation, pour n'écrire que ce que l'utilisateur a vu (R14, R15).
 *
 * @property ManufacturingOrderImportPlan $resource
 */
class ManufacturingOrderImportPreviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'fingerprint' => $this->resource->fingerprint(),
            'created' => count($this->resource->creations),
            'updated' => count($this->resource->updates),
            'unchanged' => count($this->resource->unchanged),
            'ignored' => array_map(fn (IgnoredLine $ignored): array => [
                'line' => $ignored->line,
                'number' => $ignored->number,
                'reason' => $ignored->reason,
            ], $this->resource->ignored),
        ];
    }
}
