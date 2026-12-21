<?php

namespace App\Http\Requests\Admin;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Consultation du journal avec filtre facultatif par type d'événement
 * (spécification 002, A2, A-24). Droits : AuditLogPolicy::viewAny.
 */
class AuditLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', AuditLog::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'event' => ['nullable', 'string', Rule::enum(AuditEvent::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['event' => "type d'événement"];
    }

    public function event(): ?AuditEvent
    {
        $event = $this->validated('event');

        return $event === null ? null : AuditEvent::from($event);
    }
}
