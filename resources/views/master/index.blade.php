@extends('layouts.app')

@section('title', 'Master Data SIMRS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Master Data Rumah Sakit &amp; Referensi Klinis</h4>
        <p class="text-muted small mb-0">Kelola data pasien (No. RM 6 digit), dokter, tenaga kesehatan, poli, ruangan, obat, tindakan, ICD-10/9-CM, lab, dan radiologi.</p>
    </div>
</div>

@include('master.partials.nav-tabs')

@php
    $groups = [
        [
            'title' => 'Pasien & Sumber Daya Manusia (SDM)',
            'items' => [
                ['title' => 'Master Pasien', 'count' => $counts['patients'], 'unit' => 'pasien terdaftar', 'desc' => 'No. RM 6 digit otomatis, NIK terenkripsi AES-256, demografi & asuransi.', 'route' => 'master.patients.index', 'params' => [], 'icon' => 'bi-person-vcard', 'color' => 'primary'],
                ['title' => 'Master Dokter', 'count' => $counts['doctors'], 'unit' => 'dokter aktif/terdaftar', 'desc' => 'Data dokter spesialis/umum, SIP, STR, IHS SATUSEHAT & tarif konsultasi.', 'route' => 'master.doctors.index', 'params' => [], 'icon' => 'bi-heart-pulse', 'color' => 'success'],
                ['title' => 'Tenaga Kesehatan', 'count' => $counts['practitioners'], 'unit' => 'nakes non-dokter', 'desc' => 'Perawat, bidan, apoteker, analis lab, radiografer & perekam medis.', 'route' => 'master.practitioners.index', 'params' => [], 'icon' => 'bi-person-badge', 'color' => 'info'],
            ],
        ],
        [
            'title' => 'Fasilitas, Poliklinik & Ruangan',
            'items' => [
                ['title' => 'Poliklinik & IGD', 'count' => $counts['polyclinics'], 'unit' => 'unit layanan', 'desc' => 'Daftar poli rawat jalan, IGD, kuota harian & Location ID SATUSEHAT.', 'route' => 'master.polyclinics.index', 'params' => [], 'icon' => 'bi-building', 'color' => 'primary'],
                ['title' => 'Ruangan & Tempat Tidur', 'count' => $counts['rooms'], 'unit' => 'ruangan', 'desc' => 'Ruang periksa, IGD, bangsal rawat inap, ICU & kapasitas tempat tidur.', 'route' => 'master.rooms.index', 'params' => [], 'icon' => 'bi-door-open', 'color' => 'warning'],
                ['title' => 'Fasilitas Pelayanan Kesehatan', 'count' => $counts['facilities'], 'unit' => 'faskes', 'desc' => 'Profil rumah sakit utama & klinik satelit beserta Organization ID.', 'route' => 'master.facilities.index', 'params' => [], 'icon' => 'bi-hospital', 'color' => 'secondary'],
            ],
        ],
        [
            'title' => 'Katalog Klinis, Farmasi & Penunjang',
            'items' => [
                ['title' => 'Master Obat & Formularium', 'count' => $counts['medications'], 'unit' => 'item obat', 'desc' => 'Katalog obat dengan kode KFA SATUSEHAT, stok minimum & harga.', 'route' => 'master.medications.index', 'params' => [], 'icon' => 'bi-capsule', 'color' => 'danger', 'badge' => $counts['low_stock_medications'] > 0 ? $counts['low_stock_medications'] . ' stok menipis' : null],
                ['title' => 'Master Tindakan Medis', 'count' => $counts['medical_actions'], 'unit' => 'tindakan', 'desc' => 'Tarif tindakan medis, mapping poli & kode prosedur ICD-9-CM.', 'route' => 'master.actions.index', 'params' => [], 'icon' => 'bi-activity', 'color' => 'success'],
                ['title' => 'Diagnosis ICD-10', 'count' => $counts['icd10_codes'], 'unit' => 'kode ICD-10', 'desc' => 'Referensi standar diagnosis penyakit WHO ICD-10 untuk EMR & Casemix.', 'route' => 'master.icd.index', 'params' => ['tab' => 'icd10'], 'icon' => 'bi-journal-medical', 'color' => 'primary'],
                ['title' => 'Prosedur ICD-9-CM', 'count' => $counts['icd9cm_codes'], 'unit' => 'kode ICD-9-CM', 'desc' => 'Referensi standar prosedur & tindakan medis klinis ICD-9-CM.', 'route' => 'master.icd.index', 'params' => ['tab' => 'icd9cm'], 'icon' => 'bi-scissors', 'color' => 'info'],
                ['title' => 'Master Laboratorium', 'count' => $counts['laboratory_tests'], 'unit' => 'parameter lab', 'desc' => 'Daftar pemeriksaan laboratorium klinik, nilai normal & kode LOINC.', 'route' => 'master.lab-tests.index', 'params' => [], 'icon' => 'bi-eyedropper', 'color' => 'warning'],
                ['title' => 'Master Radiologi', 'count' => $counts['radiology_tests'], 'unit' => 'pemeriksaan', 'desc' => 'Pemeriksaan X-Ray, USG, CT-Scan, MRI, EKG & kode LOINC.', 'route' => 'master.radiology-tests.index', 'params' => [], 'icon' => 'bi-radioactive', 'color' => 'dark'],
            ],
        ],
    ];
@endphp

@foreach($groups as $group)
    <div class="mb-4">
        <h6 class="text-uppercase text-muted fw-bold small mb-2">{{ $group['title'] }}</h6>
        <div class="row g-3">
            @foreach($group['items'] as $card)
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-3 bg-{{ $card['color'] }}-subtle text-{{ $card['color'] }} d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="bi {{ $card['icon'] }} fs-5"></i>
                                        </span>
                                        <div>
                                            <h6 class="fw-bold mb-0">{{ $card['title'] }}</h6>
                                            <small class="text-muted">{{ number_format($card['count']) }} {{ $card['unit'] }}</small>
                                        </div>
                                    </div>
                                    @if(!empty($card['badge']))
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $card['badge'] }}</span>
                                    @endif
                                </div>
                                <p class="text-muted small mb-3">{{ $card['desc'] }}</p>
                            </div>
                            <div>
                                <a href="{{ route($card['route'], $card['params']) }}" class="btn btn-sm btn-outline-primary w-100">
                                    Buka {{ $card['title'] }} <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endforeach
@endsection
