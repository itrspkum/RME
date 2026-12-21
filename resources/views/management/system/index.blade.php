@extends('layouts.app')

@section('title', 'Backup Database & API SIMRS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Backup Database &amp; API Konektivitas SIMRS</h4>
        <p class="text-muted small mb-0">Kelola token autentikasi REST API (`/api/v1/*`) dan ekspor backup SQL seluruh tabel database MySQL.</p>
    </div>
    <a href="{{ route('management.system.backup-sql') }}" class="btn btn-success btn-sm">
        <i class="bi bi-database-down me-1"></i> Download Backup SQL Database
    </a>
</div>

@if(session('generated_api_token'))
    <div class="alert alert-success border-0 shadow-sm">
        <div class="fw-bold mb-1">Token API SIMRS Baru (Salin sekarang, tidak ditampilkan ulang):</div>
        <code class="fs-6 user-select-all">{{ session('generated_api_token') }}</code>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-key-fill me-2 text-primary"></i>Token API SIMRS Eksternal</span>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newApiTokenModal">+ Buat Token API</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead><tr><th>Nama Klien</th><th>Hak Akses</th><th>Terakhir Dipakai</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach($tokens as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->name }}</td>
                                <td><code>{{ implode(', ', $t->abilities ?? []) }}</code></td>
                                <td>{{ $t->last_used_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                                <td><span class="badge {{ $t->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $t->is_active ? 'AKTIF' : 'NONAKTIF' }}</span></td>
                                <td>
                                    @if($t->is_active)
                                        <form method="POST" action="{{ route('management.system.tokens.revoke', $t) }}">@csrf @method('PATCH')<button class="btn btn-outline-danger btn-sm py-0 px-2">Cabut</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-plug me-2 text-success"></i>Daftar Endpoint REST API SIMRS (`/api/v1/...`)</div>
            <div class="card-body small">
                <ul class="mb-0">
                    <li><code>GET /api/v1/health</code> — Health check layanan SIMRS (Publik)</li>
                    <li><code>GET /api/v1/executive-summary</code> — Ringkasan KPI Direksi (Header: <code>Authorization: Bearer &lt;token&gt;</code>)</li>
                    <li><code>GET /api/v1/patients</code> — Daftar pasien terintegrasi</li>
                    <li><code>GET /api/v1/beds</code> — Status tempat tidur &amp; ketersediaan kamar</li>
                    <li><code>GET /api/v1/pharmacy/stocks</code> — Stok obat aktif &amp; kode KFA</li>
                    <li><code>GET /api/v1/finance/summary</code> — Ringkasan pendapatan &amp; piutang (butuh ability <code>finance:read</code>)</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-table me-2 text-primary"></i>Status Tabel Database MySQL ({{ $tables->count() }} tabel)</div>
            <div class="table-responsive" style="max-height:420px;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead><tr><th>Nama Tabel</th><th class="text-end">Jumlah Baris</th></tr></thead>
                    <tbody>
                        @foreach($tables as $tb)
                            <tr><td><code>{{ $tb['name'] }}</code></td><td class="text-end fw-semibold">{{ number_format($tb['rows'], 0, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="newApiTokenModal" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('management.system.tokens.store') }}" class="modal-content">@csrf
    <div class="modal-header"><h6 class="modal-title fw-bold">Buat Token API SIMRS Baru</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body small row g-2">
        <div class="col-12"><label class="form-label">Nama Aplikasi / Integrasi</label><input type="text" name="name" class="form-control form-control-sm" required placeholder="Contoh: SIMRS Legacy Sync"></div>
        <div class="col-12">
            <label class="form-label">Hak Akses (Abilities)</label>
            <div class="d-flex flex-wrap gap-2">
                @foreach(['dashboard:read','patients:read','beds:read','pharmacy:read','finance:read'] as $ab)
                    <label class="form-check-label small border rounded px-2 py-1"><input type="checkbox" class="form-check-input me-1" name="abilities[]" value="{{ $ab }}" checked>{{ $ab }}</label>
                @endforeach
            </div>
        </div>
        <div class="col-12"><label class="form-label">Masa Berlaku (Hari, opsional)</label><input type="number" name="expires_days" class="form-control form-control-sm" value="365"></div>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Generate Token</button></div>
</form></div></div>
@endsection
