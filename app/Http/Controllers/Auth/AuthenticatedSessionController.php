<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $request->session()->put('last_activity_ts', time());

        $user = $request->user();
        $user->loadMissing('role');

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        AuditService::log(
            AuditAction::LOGIN,
            'auth',
            "Login berhasil: {$user->name} ({$user->username})",
            $user,
            null,
            ['role' => $user->role?->code],
            $user
        );

        return redirect()->intended(route('dashboard'))
            ->with('success', "Selamat datang kembali, {$user->name}.");
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing('role');
            AuditService::log(
                AuditAction::LOGOUT,
                'auth',
                "Logout pengguna: {$user->name} ({$user->username})",
                $user,
                null,
                null,
                $user
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah keluar dari sistem dengan aman.');
    }
}
