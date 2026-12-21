<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $userService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $roleId = $request->input('role_id');
        $status = $request->input('status');

        $users = User::query()
            ->with('role:id,code,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('unit_name', 'like', "%{$search}%");
                });
            })
            ->when(filled($roleId), fn ($query) => $query->where('role_id', $roleId))
            ->when($status !== null && $status !== '', fn ($query) => $query->where('is_active', (bool) $status))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $roles = Role::query()->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles', 'search', 'roleId', 'status'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->createUser($request->validated());

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->updateUser($user, $request->validated());

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $updated = $this->userService->toggleActiveStatus($user);

        return redirect()->route('admin.users.index')
            ->with('success', "Status akun {$updated->username} berhasil diubah menjadi " . ($updated->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function resetPassword(ResetPasswordRequest $request, User $user): RedirectResponse
    {
        $this->userService->resetPassword($user, $request->validated('password'));

        return redirect()->route('admin.users.index')
            ->with('success', "Password pengguna {$user->username} berhasil direset.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $snapshot = [
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role?->code,
        ];

        $user->delete();

        AuditService::log(
            AuditAction::DELETE,
            'users',
            "Menghapus (soft delete) akun pengguna: {$user->name} ({$user->username})",
            $user,
            $snapshot,
            null
        );

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$user->name} berhasil dihapus.");
    }
}
