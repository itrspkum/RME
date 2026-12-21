<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserManagementService
{
    public function createUser(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role_id' => $data['role_id'],
                'nip' => $data['nip'] ?? null,
                'sip' => $data['sip'] ?? null,
                'phone' => $data['phone'] ?? null,
                'unit_name' => $data['unit_name'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'email_verified_at' => now(),
            ]);

            $user->roles()->sync([$data['role_id']]);
            $user->load('role');

            AuditService::log(
                AuditAction::CREATE,
                'users',
                "Membuat akun pengguna baru: {$user->name} ({$user->username})",
                $user,
                null,
                [
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role?->code,
                    'unit_name' => $user->unit_name,
                    'is_active' => $user->is_active,
                ]
            );

            return $user;
        });
    }

    public function updateUser(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->loadMissing('role');

            $oldSnapshot = [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role?->code,
                'nip' => $user->nip,
                'sip' => $user->sip,
                'phone' => $user->phone,
                'unit_name' => $user->unit_name,
                'is_active' => $user->is_active,
            ];

            $payload = [
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'role_id' => $data['role_id'],
                'nip' => $data['nip'] ?? null,
                'sip' => $data['sip'] ?? null,
                'phone' => $data['phone'] ?? null,
                'unit_name' => $data['unit_name'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? $user->is_active),
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make($data['password']);
            }

            $user->update($payload);
            $user->roles()->sync([$data['role_id']]);
            $user->load('role');

            $newSnapshot = [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role?->code,
                'nip' => $user->nip,
                'sip' => $user->sip,
                'phone' => $user->phone,
                'unit_name' => $user->unit_name,
                'is_active' => $user->is_active,
            ];

            AuditService::log(
                AuditAction::UPDATE,
                'users',
                "Memperbarui data pengguna: {$user->name} ({$user->username})",
                $user,
                $oldSnapshot,
                $newSnapshot
            );

            return $user;
        });
    }

    public function toggleActiveStatus(User $user): User
    {
        return DB::transaction(function () use ($user): User {
            $previousStatus = $user->is_active;
            $user->update(['is_active' => ! $previousStatus]);

            AuditService::log(
                AuditAction::TOGGLE_STATUS,
                'users',
                ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan') . " akun pengguna: {$user->username}",
                $user,
                ['is_active' => $previousStatus],
                ['is_active' => $user->is_active]
            );

            return $user;
        });
    }

    public function resetPassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->update([
                'password' => Hash::make($newPassword),
            ]);

            AuditService::log(
                AuditAction::RESET_PASSWORD,
                'users',
                "Mereset password pengguna: {$user->username}",
                $user
            );
        });
    }

    public function syncRolePermissions(Role $role, array $permissionIds): Role
    {
        return DB::transaction(function () use ($role, $permissionIds): Role {
            $oldCodes = $role->permissions()->pluck('code')->sort()->values()->all();
            $role->permissions()->sync($permissionIds);
            $newCodes = $role->permissions()->pluck('code')->sort()->values()->all();

            AuditService::log(
                AuditAction::PERMISSION_SYNC,
                'roles',
                "Memperbarui hak akses role: {$role->name} ({$role->code})",
                $role,
                ['permissions' => $oldCodes],
                ['permissions' => $newCodes]
            );

            return $role->load('permissions');
        });
    }
}
