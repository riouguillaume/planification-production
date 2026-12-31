<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Suppression d'une catégorie RH (LK1), comme un type d'opération
 * (DeleteOperationType) : utilisée par au moins une entrée, elle est archivée ;
 * jamais utilisée, elle est réellement supprimée. La clé étrangère
 * hr_entries.hr_category_id (ON DELETE RESTRICT) sert de filet.
 */
class DeleteHrCategory
{
    /**
     * Code d'erreur MySQL d'une ligne parente encore référencée.
     */
    private const MYSQL_ROW_IS_REFERENCED = 1451;

    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @return bool vrai si la catégorie a été archivée (utilisée), faux si elle
     *              a été réellement supprimée
     */
    public function __invoke(HrCategory $hrCategory, User $actor): bool
    {
        return DB::transaction(function () use ($hrCategory, $actor): bool {
            $category = HrCategory::query()->lockForUpdate()->find($hrCategory->getKey())
                ?? throw new SettingsItemMissing('settings.hr-categories.index');

            if (HrEntry::query()->where('hr_category_id', $category->id)->exists()) {
                $this->archive($category, $actor);

                return true;
            }

            try {
                $category->delete();
            } catch (QueryException $exception) {
                if (($exception->errorInfo[1] ?? null) !== self::MYSQL_ROW_IS_REFERENCED) {
                    throw $exception;
                }

                $this->archive($category, $actor);

                return true;
            }

            $this->logger->record(AuditEvent::HrCategoryDeleted, $actor, null, [
                'id' => $category->id,
                'label' => $category->name,
            ]);

            return false;
        });
    }

    private function archive(HrCategory $category, User $actor): void
    {
        if ($category->isArchived()) {
            return;
        }

        $category->forceFill(['archived_at' => now()])->save();

        $this->logger->record(AuditEvent::HrCategoryArchived, $actor, null, [
            'id' => $category->id,
            'label' => $category->name,
        ]);
    }
}
