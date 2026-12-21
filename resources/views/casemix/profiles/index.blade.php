@extends('layouts.app')

@section('title', 'Profil Format TXT Casemix')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">Profil Format &amp; Mapping Kolom TXT</h4>
        <p class="text-muted small mb-0">Daftar profil format TXT yang tersimpan agar dapat digunakan ulang secara otomatis pada unggahan berikutnya.</p>
    </div>
    <a href="{{ route('casemix.imports.index') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-cloud-arrow-up me-1"></i> Upload TXT Baru
    </a>
</div>

<div class="row g-3">
    @forelse($profiles as $profile)
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold">{{ $profile->name }}</span>
                        <span class="badge bg-info text-dark ms-1">{{ $profile->format_type }}</span>
                        @if($profile->is_system)
                            <span class="badge bg-secondary ms-1">Sistem</span>
                        @endif
                    </div>
                    @if(!$profile->is_system)
                        <form method="POST" action="{{ route('casemix.profiles.destroy', $profile) }}" onsubmit="return confirm('Hapus profil ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                        </form>
                    @endif
                </div>
                <div class="card-body small">
                    <div class="mb-2 text-muted">
                        Encoding: <strong>{{ $profile->encoding }}</strong> &bull;
                        Delimiter: <strong>{{ \App\Services\Casemix\TxtDelimiterDetector::labelFor($profile->delimiter) }}</strong> &bull;
                        Header: <strong>{{ $profile->has_header ? 'Ya' : 'Tidak' }}</strong>
                    </div>
                    <div class="fw-semibold mb-1">Mapping Kolom ({{ $profile->columnMappings->count() }}):</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($profile->columnMappings as $map)
                            <span class="badge bg-light text-dark border">
                                <code>{{ $map->source_column }}</code> &rarr; <span class="text-primary">{{ $map->target_field }}</span>
                            </span>
                        @empty
                            <span class="text-muted">Menggunakan auto-mapping E-Klaim / standar.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="alert alert-info">Belum ada profil format tersimpan. Lakukan mapping kolom manual pada preview TXT lalu centang simpan profil.</div>
        </div>
    @endforelse
</div>
@endsection
