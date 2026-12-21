@extends('layouts.app')

@section('title', 'Role & Hak Akses')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-0">Role &amp; Hak Akses (RBAC)</h4>
    <p class="text-muted small mb-0">Pengaturan kewenangan akses modul EMR dan administrasi berdasarkan peran petugas rumah sakit.</p>
</div>

<div class="row g-3">
    @foreach($roles as $role)
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold text-primary">{{ $role->name }}</span>
                        <span class="badge bg-light text-secondary border ms-1">{{ $role->code }}</span>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">{{ $role->users_count }} pengguna</span>
                </div>
                <div class="card-body">
                    <p class="small text-muted">{{ $role->description }}</p>

                    <form method="POST" action="{{ route('admin.roles.permissions.update', $role) }}">
                        @csrf
                        @method('PUT')

                        @php
                            $assignedIds = $role->permissions->pluck('id')->all();
                        @endphp

                        <div class="row g-2 mb-3">
                            @foreach($permissionsByModule as $moduleName => $modulePermissions)
                                <div class="col-md-6">
                                    <div class="p-2 rounded bg-light border h-100">
                                        <div class="fw-semibold text-uppercase small text-secondary mb-1" style="font-size: 0.72rem;">
                                            {{ str_replace('_', ' ', $moduleName) }}
                                        </div>
                                        @foreach($modulePermissions as $perm)
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    name="permissions[]"
                                                    value="{{ $perm->id }}"
                                                    id="role_{{ $role->id }}_perm_{{ $perm->id }}"
                                                    @checked(in_array($perm->id, $assignedIds, true))
                                                >
                                                <label class="form-check-label small" for="role_{{ $role->id }}_perm_{{ $perm->id }}">
                                                    {{ $perm->name }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-save me-1"></i> Simpan Hak Akses {{ $role->name }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
