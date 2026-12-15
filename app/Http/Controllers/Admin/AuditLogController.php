<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:activity,logins'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $type = $filters['type'] ?? 'activity';
        $term = $filters['search'] ?? null;

        $logs = $type === 'logins'
            ? LoginLog::query()
                ->when($term, fn ($q) => $q->where(fn ($q) => $q->where('email', 'like', "%{$term}%")->orWhere('event', $term)))
                ->latest('id')->paginate(50)->withQueryString()
                ->through(fn (LoginLog $l) => [
                    'id' => $l->id,
                    'when' => $l->created_at->toIso8601String(),
                    'event' => $l->event,
                    'email' => $l->email,
                    'ip_address' => $l->ip_address,
                    'user_agent' => $l->user_agent,
                ])
            : ActivityLog::with('user:id,name')
                ->when($term, fn ($q) => $q->where('action', 'like', "%{$term}%"))
                ->latest('id')->paginate(50)->withQueryString()
                ->through(fn (ActivityLog $l) => [
                    'id' => $l->id,
                    'when' => $l->created_at->toIso8601String(),
                    'actor' => $l->user->name ?? 'System',
                    'action' => $l->action,
                    'subject' => $l->subject_type ? "{$l->subject_type} #{$l->subject_id}" : null,
                    'properties' => $l->properties,
                    'ip_address' => $l->ip_address,
                ]);

        return Inertia::render('admin/audit/Index', [
            'type' => $type,
            'logs' => $logs,
            'filters' => $filters,
        ]);
    }
}
