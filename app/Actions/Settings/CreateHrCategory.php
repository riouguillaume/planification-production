<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Models\HrCategory;
use App\Models\User;
use App\Rules\UniqueHrCategoryName;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'une catégorie RH (section 21, LK1), journalisée.
 */
class CreateHrCategory
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{name: string, color: string}  $data
     */
    public function __invoke(array $data, User $actor): HrCategory
    {
        try {
            return DB::transaction(function () use ($data, $actor): HrCategory {
                $category = HrCategory::create(['name' => $data['name'], 'color' => $data['color']]);

                $this->logger->record(AuditEvent::HrCategoryCreated, $actor, null, [
                    'id' => $category->id,
                    'label' => $category->name,
                ]);

                return $category;
            });
        } catch (UniqueConstraintViolationException) {
            // Deux créations simultanées du même nom (docs/DATABASE.md).
            throw ValidationException::withMessages(['name' => UniqueHrCategoryName::ACTIVE_MESSAGE]);
        }
    }
}
