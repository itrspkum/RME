@extends('layouts.app')

@section('title', 'Pusat Notifikasi & Warning RS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Pusat Notifikasi &amp; Peringatan Dini SIMRS</h4>
        <p class="text-muted small mb-0">Monitoring otomatis obat habis/ED, klaim pending, LOS tinggi, tempat tidur penuh, kalibrasi alkes, piutang, dan integrasi.</p>
    </div>
    <form method="POST" action="{{ route('management.notifications.scan') }}">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-radar me-1"></i> Pindai Kondisi Database Sekarang</button>
    </form>
</div>

<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile danger h-100"><div class="card-body p-3"><div class="small text-muted">Prioritas Kritis</div><div class="fs-4 fw-bold text-danger">{{ $summary['critical'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile amber h-100"><div class="card-body p-3"><div class="small text-muted">Belum Dibaca</div><div class="fs-4 fw-bold text-warning-emphasis">{{ $summary['unread'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile lightblue h-100"><div class="card-body p-3"><div class="small text-muted">Dalam Tindak Lanjut</div><div class="fs-4 fw-bold text-primary">{{ $summary['in_progress'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card exec-kpi-tile green h-100"><div class="card-body p-3"><div class="small text-muted">Terselesaikan</div><div class="fs-4 fw-bold text-success">{{ $summary['resolved'] }}</div></div></div></div>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('management.notifications.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small mb-1">Kategori</label><select name="category" class="form-select form-select-sm"><option value="">Semua Kategori</option>@foreach(['farmasi','casemix','rawat_inap','satusehat','aset','keuangan','rekam_medis','pasien'] as $cat)<option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ strtoupper($cat) }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">Prioritas</label><select name="priority" class="form-select form-select-sm"><option value="">Semua</option>@foreach(['critical','high','medium','low'] as $pr)<option value="{{ $pr }}" {{ request('priority') === $pr ? 'selected' : '' }}>{{ strtoupper($pr) }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">Status</label><select name="status" class="form-select form-select-sm"><option value="">Semua</option>@foreach(['unread','in_progress','resolved'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ strtoupper($st) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label small mb-1">Kata Kunci</label><input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Cari notifikasi..."></div>
            <div class="col-auto"><button class="btn btn-primary btn-sm">Filter</button> <a href="{{ route('management.notifications.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Waktu</th><th>Prioritas</th><th>Kategori &amp; Unit PJ</th><th>Peringatan</th><th>Status</th><th>Aksi &amp; Tindak Lanjut</th></tr></thead>
            <tbody>
                @forelse($notifications as $n)
                    <tr>
                        <td class="text-nowrap">{{ $n->notified_at?->format('d/m/Y H:i') }}</td>
                        <td><span class="badge {{ $n->priority === 'critical' ? 'bg-danger' : ($n->priority === 'high' ? 'bg-warning text-dark' : 'bg-info text-dark') }}">{{ strtoupper($n->priority) }}</span></td>
                        <td><span class="badge bg-light text-dark border">{{ strtoupper($n->category) }}</span><br><small class="text-muted">{{ $n->responsible_unit }}</small></td>
                        <td><div class="fw-bold">{{ $n->title }}</div><div class="text-muted">{{ $n->message }}</div></td>
                        <td><span class="badge {{ $n->status === 'resolved' ? 'bg-success' : ($n->status === 'in_progress' ? 'bg-primary' : 'bg-secondary') }}">{{ strtoupper(str_replace('_', ' ', $n->status)) }}</span></td>
                        <td class="text-nowrap">
                            @if($n->action_url)<a href="{{ $n->action_url }}" class="btn btn-outline-primary btn-sm py-0 px-2 me-1">Detail</a>@endif
                            @if(auth()->user()->hasPermission('notifications.manage'))
                                <form method="POST" action="{{ route('management.notifications.status', $n) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <select name="status" class="form-select form-select-sm d-inline w-auto py-0" onchange="this.form.submit()">
                                        <option value="unread" {{ $n->status === 'unread' ? 'selected' : '' }}>Unread</option>
                                        <option value="in_progress" {{ $n->status === 'in_progress' ? 'selected' : '' }}>Proses</option>
                                        <option value="resolved" {{ $n->status === 'resolved' ? 'selected' : '' }}>Selesai</option>
                                    </select>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada notifikasi ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $notifications->links() }}</div>
</div>
@endsection
