@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0">Manajemen Pengguna SIMRS</h4>
        <p class="text-muted small mb-0">Kelola akun dokter, perawat, pendaftaran, farmasi, penunjang, casemix, dan administrator.</p>
    </div>
    @if(auth()->user()->hasPermission('users.manage'))
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
        </button>
    @endif
</div>

@if($errors->any())
    <div class="alert alert-danger small">
        <strong>Validasi gagal:</strong>
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Filter Card -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Cari Pengguna</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Nama, username, email, NIP, atau unit...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Role</label>
                <select name="role_id" class="form-select">
                    <option value="">Semua Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) $roleId === (string) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="1" @selected($status === '1')>Aktif</option>
                    <option value="0" @selected($status === '0')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama &amp; Identitas</th>
                    <th>Username / Email</th>
                    <th>Role</th>
                    <th>Unit / NIP / SIP</th>
                    <th>Status &amp; Login Terakhir</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->name }}</div>
                            <small class="text-muted">{{ $item->phone ?? '-' }}</small>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $item->username }}</div>
                            <small class="text-muted">{{ $item->email }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{ $item->roleBadgeColor() }}">{{ $item->role?->name ?? 'Belum diatur' }}</span>
                        </td>
                        <td class="small">
                            <div>{{ $item->unit_name ?? '-' }}</div>
                            <div class="text-muted">NIP: {{ $item->nip ?? '-' }}</div>
                            @if($item->sip)
                                <div class="text-muted">SIP: {{ $item->sip }}</div>
                            @endif
                        </td>
                        <td class="small">
                            @if($item->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Nonaktif</span>
                            @endif
                            <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                {{ $item->last_login_at ? $item->last_login_at->format('d/m/Y H:i') : 'Belum pernah login' }}
                            </div>
                        </td>
                        <td class="text-end text-nowrap">
                            @if(auth()->user()->hasPermission('users.manage'))
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary btn-edit-user"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editUserModal"
                                    data-action="{{ route('admin.users.update', $item) }}"
                                    data-user='@json($item)'
                                    title="Edit Pengguna"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-warning btn-reset-password"
                                    data-bs-toggle="modal"
                                    data-bs-target="#resetPasswordModal"
                                    data-action="{{ route('admin.users.reset-password', $item) }}"
                                    data-username="{{ $item->username }}"
                                    title="Reset Password"
                                >
                                    <i class="bi bi-key"></i>
                                </button>

                                @if(auth()->id() !== $item->id)
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $item) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $item->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <i class="bi {{ $item->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.users.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Hapus pengguna {{ $item->username }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Pengguna">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada pengguna ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="card-footer bg-white">
            {{ $users->links() }}
        </div>
    @endif
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.users.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role / Hak Akses <span class="text-danger">*</span></label>
                        <select name="role_id" class="form-select" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">NIP / NRP</label>
                        <input type="text" name="nip" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. SIP / STR</label>
                        <input type="text" name="sip" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. Telepon</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Unit / Poli / Instalasi</label>
                        <input type="text" name="unit_name" class="form-control" placeholder="contoh: Poliklinik Penyakit Dalam">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createUserActive" checked>
                            <label class="form-check-label small fw-semibold" for="createUserActive">Akun Aktif</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="editUserForm" method="POST" action="#" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Data Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="editUsername" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="editEmail" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role / Hak Akses <span class="text-danger">*</span></label>
                        <select name="role_id" id="editRoleId" class="form-select" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">NIP / NRP</label>
                        <input type="text" name="nip" id="editNip" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. SIP / STR</label>
                        <input type="text" name="sip" id="editSip" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. Telepon</label>
                        <input type="text" name="phone" id="editPhone" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Unit / Poli / Instalasi</label>
                        <input type="text" name="unit_name" id="editUnitName" class="form-control">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editIsActive">
                            <label class="form-check-label small fw-semibold" for="editIsActive">Akun Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Perbarui Data</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="resetPasswordForm" method="POST" action="#" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-key me-2 text-warning"></i>Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Reset password untuk akun: <strong id="resetPasswordUsername"></strong></p>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Baru</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning">Simpan Password Baru</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-edit-user').forEach((btn) => {
        btn.addEventListener('click', () => {
            const user = JSON.parse(btn.dataset.user);
            document.getElementById('editUserForm').action = btn.dataset.action;
            document.getElementById('editName').value = user.name || '';
            document.getElementById('editUsername').value = user.username || '';
            document.getElementById('editEmail').value = user.email || '';
            document.getElementById('editRoleId').value = user.role_id || '';
            document.getElementById('editNip').value = user.nip || '';
            document.getElementById('editSip').value = user.sip || '';
            document.getElementById('editPhone').value = user.phone || '';
            document.getElementById('editUnitName').value = user.unit_name || '';
            document.getElementById('editIsActive').checked = Boolean(user.is_active);
        });
    });

    document.querySelectorAll('.btn-reset-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('resetPasswordForm').action = btn.dataset.action;
            document.getElementById('resetPasswordUsername').textContent = btn.dataset.username;
        });
    });
});
</script>
@endpush
