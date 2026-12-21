<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = $request->input('action');
        $module = $request->input('module');
        $userId = $request->input('user_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $search = trim((string) $request->input('search'));

        $logs = AuditLog::query()
            ->with('user:id,name,username')
            ->when(filled($action), fn ($query) => $query->where('action', $action))
            ->when(filled($module), fn ($query) => $query->where('module', $module))
            ->when(filled($userId), fn ($query) => $query->where('user_id', $userId))
            ->when(filled($dateFrom), fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when(filled($dateTo), fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name', 'username']);
        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        $modules = AuditLog::query()->select('module')->distinct()->orderBy('module')->pluck('module');

        return view('admin.audit-logs.index', compact(
            'logs',
            'users',
            'actions',
            'modules',
            'action',
            'module',
            'userId',
            'dateFrom',
            'dateTo',
            'search'
        ));
    }
}
