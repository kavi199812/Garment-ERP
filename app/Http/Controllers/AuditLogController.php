<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Strictly read-only Audit & Activity Log viewer.
 * No update or delete actions are exposed so logs remain tamper-evident.
 */
class AuditLogController extends Controller
{
    public const MODULES = [
        'auth' => 'Authentication',
        'inventory' => 'Inventory & Purchasing',
        'production' => 'Production',
        'sales' => 'POS & Sales',
        'payroll' => 'HR & Payroll',
        'expenses' => 'Expenses',
        'users' => 'Users & Roles',
        'settings' => 'Settings',
        'ai_assistant' => 'AI Assistant',
    ];

    public const EVENTS = [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'reversed' => 'Reversed',
        'login_password' => 'Password Login',
        'login_pin' => 'PIN Login',
        'login_failed' => 'Failed Login',
        'logout' => 'Logout',
        'generated' => 'Payroll Generated',
        'paid' => 'Payroll Paid',
        'biometric_sync' => 'Biometric Sync',
        'csv_import' => 'CSV Import',
        'security_updated' => 'Security Updated',
        'ai_query' => 'AI Query',
    ];

    public function index(Request $request, ReportService $reportService): View|StreamedResponse
    {
        $filters = $request->only(['search', 'causer_id', 'log_name', 'event', 'from', 'to']);

        $query = Activity::query()
            ->with(['causer' => fn ($q) => $q->with('roles:id,name')])
            ->when(! empty($filters['search']), fn ($q) => $q->where('description', 'like', '%'.trim($filters['search']).'%'))
            ->when(! empty($filters['causer_id']), fn ($q) => $q->where('causer_type', 'user')->where('causer_id', $filters['causer_id']))
            ->when(! empty($filters['log_name']), fn ($q) => $q->where('log_name', $filters['log_name']))
            ->when(! empty($filters['event']), fn ($q) => $q->where('event', $filters['event']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->latest('id');

        if ($request->string('export')->toString() === 'csv') {
            $rows = (clone $query)->limit(5000)->get()->map(function (Activity $log) {
                $props = $log->properties ?? collect();
                $changes = $log->attribute_changes ?? collect();

                return [
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $log->causer?->name ?? 'System / Guest',
                    $log->causer?->roles?->first()?->name ?? '—',
                    $log->log_name,
                    $log->event ?? 'info',
                    $log->description,
                    $props->get('ip_address', ''),
                    json_encode($changes->toArray() ?: $props->toArray()),
                ];
            });

            return $reportService->streamCsv(
                'audit-logs-'.now()->format('Ymd-His').'.csv',
                ['Timestamp', 'User', 'Role', 'Module', 'Event', 'Description', 'IP Address', 'Properties'],
                $rows,
            );
        }

        $logs = $query->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name']);
        $modules = self::MODULES;
        $events = self::EVENTS;

        return view('audit-logs.index', compact('logs', 'users', 'modules', 'events', 'filters'));
    }
}
