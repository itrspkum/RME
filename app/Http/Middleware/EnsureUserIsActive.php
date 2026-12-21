<?php

namespace App\Http\Middleware;

use App\Enums\AuditAction;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            AuditService::log(
                AuditAction::LOGOUT,
                'auth',
                "Sesi dihentikan karena akun {$user->username} berstatus nonaktif.",
                $user,
                null,
                null,
                $user
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda telah dinonaktifkan.'], 403);
            }

            return redirect()->route('login')
                ->withErrors(['identity' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator SIMRS.']);
        }

        return $next($request);
    }
}
