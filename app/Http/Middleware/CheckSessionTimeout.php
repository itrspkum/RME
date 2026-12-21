<?php

namespace App\Http\Middleware;

use App\Enums\AuditAction;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $timeoutSeconds = ((int) config('session.lifetime', 30)) * 60;
            $lastActivity = (int) $request->session()->get('last_activity_ts', time());

            if ((time() - $lastActivity) > $timeoutSeconds) {
                AuditService::log(
                    AuditAction::SESSION_TIMEOUT,
                    'auth',
                    "Sesi pengguna {$user->username} berakhir otomatis karena tidak aktif.",
                    $user,
                    null,
                    null,
                    $user
                );

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Sesi berakhir karena tidak ada aktivitas. Silakan login ulang.'], 401);
                }

                return redirect()->route('login')
                    ->with('warning', 'Sesi Anda telah berakhir otomatis demi keamanan data medis. Silakan login kembali.');
            }

            $request->session()->put('last_activity_ts', time());
        }

        return $next($request);
    }
}
