<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\SimrsNotification;
use App\Services\NotificationCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationCenterController extends Controller
{
    public function __construct(private readonly NotificationCenterService $notificationService)
    {
    }

    public function index(Request $request): View
    {
        $query = SimrsNotification::query()->with(['department', 'resolver']);

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('search')) {
            $term = '%'.$request->input('search').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('message', 'like', $term)->orWhere('responsible_unit', 'like', $term));
        }

        $notifications = $query->orderByRaw("FIELD(status, 'unread', 'in_progress', 'resolved')")
            ->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low')")
            ->latest('notified_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'unread' => SimrsNotification::query()->where('status', 'unread')->count(),
            'in_progress' => SimrsNotification::query()->where('status', 'in_progress')->count(),
            'resolved' => SimrsNotification::query()->where('status', 'resolved')->count(),
            'critical' => SimrsNotification::query()->whereIn('status', ['unread', 'in_progress'])->where('priority', 'critical')->count(),
        ];

        return view('management.notifications.index', [
            'notifications' => $notifications,
            'summary' => $summary,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function scan(): RedirectResponse
    {
        $count = $this->notificationService->scanAndSyncAlerts();

        return back()->with('success', "Pemindaian otomatis selesai. {$count} indikator peringatan aktif diperbarui.");
    }

    public function updateStatus(Request $request, SimrsNotification $notification): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:unread,in_progress,resolved'],
        ]);

        $this->notificationService->updateStatus($notification, $validated['status'], $request->user());

        return back()->with('success', 'Status tindak lanjut notifikasi berhasil diperbarui.');
    }

    public function summaryJson(): JsonResponse
    {
        return response()->json($this->notificationService->getHeaderSummary());
    }
}
