<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\HrCategory;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Rétablissement d'une catégorie RH archivée (LK1). Déjà active, elle est
 * laissée telle quelle, sans entrée de journal.
 */
class RestoreHrCategory
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(HrCategory $hrCategory, User $actor): void
    {
        DB::transaction(function () use ($hrCategory, $actor): void {
            $category = HrCategory::query()->lockForUpdate()->find($hrCategory->getKey())
                ?? throw new SettingsItemMissing('settings.hr-categories.index');

            if (! $category->isArchived()) {
                return;
            }

            $category->forceFill(['archived_at' => null])->save();

            $this->logger->record(AuditEvent::HrCategoryRestored, $actor, null, [
                'id' => $category->id,
                'label' => $category->name,
            ]);
        });
    }
}
