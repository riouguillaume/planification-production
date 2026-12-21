<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Consultation du journal d'audit (P12, C8, R10), du plus récent au plus ancien.
 */
class AuditLogController extends Controller
{
    public const PER_PAGE = 50;

    public function index(): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        return view('admin.audit-log.index', [
            'entries' => AuditLog::query()
                ->with(['actor', 'targetUser'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE),
        ]);
    }
}
