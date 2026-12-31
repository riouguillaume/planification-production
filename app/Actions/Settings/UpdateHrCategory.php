<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\HrCategory;
use App\Models\User;
use App\Rules\UniqueHrCategoryName;
use App\Services\AuditLogger;
use App\Services\ChangedValues;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modification du nom et de la couleur d'une catégorie RH, active ou
 * archivée (LK1). Mêmes règles que UpdateOperationType : le dernier
 * enregistrement l'emporte, un enregistrement sans changement n'est pas
 * journalisé.
 */
class UpdateHrCategory
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{name: string, color: string}  $data
     */
    public function __invoke(HrCategory $hrCategory, array $data, User $actor): HrCategory
    {
        try {
            return DB::transaction(function () use ($hrCategory, $data, $actor): HrCategory {
                $category = HrCategory::query()->lockForUpdate()->find($hrCategory->getKey())
                    ?? throw new SettingsItemMissing('settings.hr-categories.index');

                $category->fill(['name' => $data['name'], 'color' => $data['color']]);

                if (! $category->isDirty()) {
                    return $category;
                }

                $changes = ChangedValues::of($category);
                $category->save();

                $this->logger->record(AuditEvent::HrCategoryUpdated, $actor, null, [
                    'id' => $category->id,
                    'label' => $category->name,
                    ...$changes,
                ]);

                return $category;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => UniqueHrCategoryName::ACTIVE_MESSAGE]);
        }
    }
}
