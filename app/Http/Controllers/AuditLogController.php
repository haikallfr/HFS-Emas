<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $logs = AuditLog::query()
            ->with('user:id,name,email,role')
            ->latest()
            ->limit(200)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'metadata' => $log->metadata ?? [],
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'created_at' => $log->created_at?->toIso8601String(),
                'user' => [
                    'name' => $log->user?->name,
                    'email' => $log->user?->email,
                    'role' => $log->user?->role,
                ],
            ]);

        return Inertia::render('Admin/AuditLog', [
            'logs' => $logs,
            'summary' => [
                'total' => $logs->count(),
                'logins' => $logs->where('action', 'auth.login')->count(),
                'logouts' => $logs->where('action', 'auth.logout')->count(),
                'reports' => $logs->where('action', 'report.submitted')->count(),
                'deletes' => $logs->where('action', 'report.session_deleted')->count(),
            ],
        ]);
    }
}
