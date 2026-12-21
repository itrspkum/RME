<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(private readonly UserManagementService $userService)
    {
    }

    public function index(): View
    {
        $roles = Role::query()
            ->with(['permissions:id,code,name,module'])
            ->withCount('users')
            ->orderBy('id')
            ->get();

        $permissionsByModule = Permission::query()
            ->orderBy('module')
            ->orderBy('name')
            ->get()
            ->groupBy('module');

        return view('admin.roles.index', compact('roles', 'permissionsByModule'));
    }

    public function updatePermissions(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        $permissionIds = $request->validated('permissions', []);

        $this->userService->syncRolePermissions($role, $permissionIds);

        return redirect()->route('admin.roles.index')
            ->with('success', "Hak akses untuk role {$role->name} berhasil diperbarui.");
    }
}
