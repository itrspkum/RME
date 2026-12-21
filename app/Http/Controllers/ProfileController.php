<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = auth()->user()->loadMissing('role.permissions');

        return view('profile.show', compact('user'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'profile',
            "Pengguna {$user->username} memperbarui password akun sendiri.",
            $user
        );

        return redirect()->route('profile.show')
            ->with('success', 'Password Anda berhasil diperbarui.');
    }
}
