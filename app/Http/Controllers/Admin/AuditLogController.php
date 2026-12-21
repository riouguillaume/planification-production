<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuditLogIndexRequest;
use App\Models\AuditLog;
use App\Services\AuditMetadataFormatter;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Consultation du journal d'audit (P12, C8, R10), du plus récent au plus
 * ancien, avec un filtre par type d'événement (spécification 002, A2,
 * A-24), servi par l'index (event, created_at).
 */
class AuditLogController extends Controller
{
    public const PER_PAGE = 50;

    public function index(AuditLogIndexRequest $request, AuditMetadataFormatter $formatter): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $event = $request->event();

        return view('admin.audit-log.index', [
            'entries' => AuditLog::query()
                ->with(['actor', 'targetUser'])
                ->when($event, fn ($query, AuditEvent $event) => $query->where('event', $event))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'events' => AuditEvent::cases(),
            'selectedEvent' => $event,
            'formatter' => $formatter,
        ]);
    }
}
