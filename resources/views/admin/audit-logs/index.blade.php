@extends('layouts.app')

@section('title', 'Audit Trail Aktivitas')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-0">Audit Trail Aktivitas Sistem</h4>
    <p class="text-muted small mb-0">Rekam jejak login, logout, session timeout, perubahan pengguna, dan akses data medis.</p>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Kata Kunci</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Deskripsi, username, IP...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Pengguna</label>
                <select name="user_id" class="form-select">
                    <option value="">Semua</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected((string) $userId === (string) $u->id)>{{ $u->username }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Aksi</label>
                <select name="action" class="form-select">
                    <option value="">Semua</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Modul</label>
                <select name="module" class="form-select">
                    <option value="">Semua</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" @selected($module === $mod)>{{ $mod }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control" title="Dari tanggal">
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control" title="Sampai tanggal">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna / Role</th>
                    <th>Modul &amp; Aksi</th>
                    <th>Deskripsi</th>
                    <th>IP Address</th>
                    <th class="text-end">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $log->username ?? 'Sistem' }}</div>
                            <span class="badge bg-light text-secondary border">{{ $log->role_code ?? '-' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-dark">{{ $log->module }}</span>
                            <span class="badge bg-primary-subtle text-primary">{{ $log->action }}</span>
                        </td>
                        <td>{{ $log->description }}</td>
                        <td class="text-nowrap text-muted">{{ $log->ip_address ?? '-' }}</td>
                        <td class="text-end">
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-info btn-audit-detail"
                                data-bs-toggle="modal"
                                data-bs-target="#auditDetailModal"
                                data-log='@json($log)'
                            >
                                <i class="bi bi-eye"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada log audit.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="card-footer bg-white">
            {{ $logs->links() }}
        </div>
    @endif
</div>

<!-- Audit Detail Modal -->
<div class="modal fade" id="auditDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-journal-text me-2 text-primary"></i>Detail Audit Log</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <p><strong>Deskripsi:</strong> <span id="auditDesc"></span></p>
                <p><strong>User Agent:</strong> <span id="auditUa" class="text-muted"></span></p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="fw-semibold mb-1">Nilai Sebelum (Old Values)</div>
                        <pre id="auditOld" class="p-2 bg-light border rounded" style="max-height: 240px; overflow: auto;"></pre>
                    </div>
                    <div class="col-md-6">
                        <div class="fw-semibold mb-1">Nilai Sesudah (New Values)</div>
                        <pre id="auditNew" class="p-2 bg-light border rounded" style="max-height: 240px; overflow: auto;"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-audit-detail').forEach((btn) => {
        btn.addEventListener('click', () => {
            const log = JSON.parse(btn.dataset.log);
            document.getElementById('auditDesc').textContent = log.description || '-';
            document.getElementById('auditUa').textContent = log.user_agent || '-';
            document.getElementById('auditOld').textContent = log.old_values ? JSON.stringify(log.old_values, null, 2) : '-';
            document.getElementById('auditNew').textContent = log.new_values ? JSON.stringify(log.new_values, null, 2) : '-';
        });
    });
});
</script>
@endpush
