<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\WhatsappLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $eventType = $request->query('event_type');
        $severity = $request->query('severity');
        $divisionId = $request->query('division_id');

        $query = AuditLog::query()
            ->with(['user', 'division'])
            ->latest('created_at');

        if ($eventType) {
            $query->where('event_type', $eventType);
        }
        if ($severity) {
            $query->where('severity', $severity);
        }
        if ($divisionId) {
            $query->where('division_id', $divisionId);
        }

        $logs = $query->paginate(30)->withQueryString();
        $whatsappLogs = WhatsappLog::query()->latest('id')->limit(20)->get();
        $divisions = Division::query()->orderBy('name')->get();
        $eventTypes = AuditLog::query()->select('event_type')->distinct()->orderBy('event_type')->pluck('event_type');

        return view('admin.audit-logs.index', compact(
            'logs',
            'whatsappLogs',
            'divisions',
            'eventTypes',
            'eventType',
            'severity',
            'divisionId',
        ));
    }
}
