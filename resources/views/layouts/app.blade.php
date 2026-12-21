<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIMRS EMR') — {{ config('app.name') }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/simrs.css') }}">
    @stack('styles')
</head>
<body>
@php
    $authUser = auth()->user();
    $hospitalName = \App\Models\HospitalSetting::getValue('hospital_name', 'RS PKU Muhammadiyah Pamotan');
    $hospitalCode = \App\Models\HospitalSetting::getValue('hospital_code', '3171001');
    $satusehatEnv = strtoupper((string) \App\Models\HospitalSetting::getValue('satusehat_env', 'sandbox'));
@endphp

<div class="simrs-wrapper">
    <!-- Sidebar -->
    <aside id="simrsSidebar" class="simrs-sidebar">
        <div class="simrs-brand">
            <div class="simrs-brand-icon">
                <i class="bi bi-hospital"></i>
            </div>
            <div>
                <div class="fw-bold text-white lh-sm">SIMRS EMR</div>
                <small class="text-white-50 d-block" style="font-size: 0.72rem;">RME &bull; SATUSEHAT FHIR R4</small>
            </div>
        </div>

        <nav class="simrs-nav">
            <div class="simrs-nav-label">Utama</div>
            <a href="{{ route('dashboard') }}" class="simrs-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-left"><i class="bi bi-speedometer2"></i> Dashboard Operasional</span>
            </a>
            @if($authUser->hasPermission('executive.dashboard.view'))
                <a href="{{ route('management.executive.index') }}" class="simrs-nav-link {{ request()->routeIs('management.executive.*') ? 'active' : '' }}">
                    <span class="nav-left"><i class="bi bi-graph-up-arrow"></i> Dashboard Direksi</span>
                </a>
            @endif
            @if($authUser->hasPermission('ai.analytics.view'))
                <a href="{{ route('management.ai-analytics.index') }}" class="simrs-nav-link {{ request()->routeIs('management.ai-analytics.*') ? 'active' : '' }}">
                    <span class="nav-left"><i class="bi bi-stars"></i> AI Analytics RS</span>
                </a>
            @endif
            @if($authUser->hasPermission('notifications.view'))
                <a href="{{ route('management.notifications.index') }}" class="simrs-nav-link {{ request()->routeIs('management.notifications.*') ? 'active' : '' }}">
                    <span class="nav-left"><i class="bi bi-bell-fill"></i> Pusat Notifikasi</span>
                </a>
            @endif

            @if($authUser->hasPermission('reports.patients.view') || $authUser->hasPermission('inpatient.monitor.view') || $authUser->hasPermission('pharmacy.analytics.view') || $authUser->hasPermission('finance.view') || $authUser->hasPermission('casemix.claims.view') || $authUser->hasPermission('hr.view') || $authUser->hasPermission('assets.view') || $authUser->hasPermission('quality.view') || $authUser->hasPermission('referrals.view') || $authUser->hasPermission('integrations.view'))
                <div class="simrs-nav-label">Manajemen Eksekutif</div>
                @if($authUser->hasPermission('reports.patients.view'))
                    <a href="{{ route('management.reports.patients.index') }}" class="simrs-nav-link {{ request()->routeIs('management.reports.patients.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-file-earmark-bar-graph"></i> Laporan Pasien (20)</span>
                    </a>
                @endif
                @if($authUser->hasPermission('inpatient.monitor.view'))
                    <a href="{{ route('management.inpatient.index') }}" class="simrs-nav-link {{ request()->routeIs('management.inpatient.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-hospital"></i> Rawat Inap &amp; Bed</span>
                    </a>
                @endif
                @if($authUser->hasPermission('pharmacy.analytics.view'))
                    <a href="{{ route('management.pharmacy.index') }}" class="simrs-nav-link {{ request()->routeIs('management.pharmacy.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-capsule"></i> Farmasi &amp; Obat</span>
                    </a>
                @endif
                @if($authUser->hasPermission('finance.view'))
                    <a href="{{ route('management.finance.index') }}" class="simrs-nav-link {{ request()->routeIs('management.finance.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-cash-coin"></i> Keuangan &amp; Akuntansi</span>
                    </a>
                @endif
                @if($authUser->hasPermission('casemix.claims.view') || $authUser->hasPermission('casemix.verify'))
                    <a href="{{ route('management.casemix.index') }}" class="simrs-nav-link {{ request()->routeIs('management.casemix.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-shield-check"></i> Casemix &amp; Klaim BPJS</span>
                    </a>
                @endif
                @if($authUser->hasPermission('lab.analytics.view') || $authUser->hasPermission('radiology.analytics.view') || $authUser->hasPermission('support.lab.manage') || $authUser->hasPermission('support.radiology.manage'))
                    <a href="{{ route('management.support.index') }}" class="simrs-nav-link {{ request()->routeIs('management.support.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-activity"></i> Lab &amp; Radiologi Analitik</span>
                    </a>
                @endif
                @if($authUser->hasPermission('hr.view'))
                    <a href="{{ route('management.hr.index') }}" class="simrs-nav-link {{ request()->routeIs('management.hr.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-person-workspace"></i> Manajemen SDM</span>
                    </a>
                @endif
                @if($authUser->hasPermission('assets.view'))
                    <a href="{{ route('management.assets.index') }}" class="simrs-nav-link {{ request()->routeIs('management.assets.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-box-seam"></i> Logistik &amp; Aset</span>
                    </a>
                @endif
                @if($authUser->hasPermission('referrals.view'))
                    <a href="{{ route('management.referrals.index') }}" class="simrs-nav-link {{ request()->routeIs('management.referrals.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-arrow-left-right"></i> Manajemen Rujukan</span>
                    </a>
                @endif
                @if($authUser->hasPermission('quality.view'))
                    <a href="{{ route('management.quality.index') }}" class="simrs-nav-link {{ request()->routeIs('management.quality.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-award"></i> Indikator Mutu RS</span>
                    </a>
                @endif
                @if($authUser->hasPermission('integrations.view') || $authUser->hasPermission('satusehat.view'))
                    <a href="{{ route('management.integrations.index') }}" class="simrs-nav-link {{ request()->routeIs('management.integrations.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-diagram-3"></i> Integrasi Eksternal</span>
                    </a>
                @endif
            @endif

            <div class="simrs-nav-label">Pelayanan &amp; EMR</div>
            @if($authUser->hasPermission('registration.view'))
                @php $regActive = request()->routeIs('registrations.*'); @endphp
                <a class="simrs-nav-link {{ $regActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#registrationMenuCollapse" role="button" aria-expanded="{{ $regActive ? 'true' : 'false' }}">
                    <span class="nav-left"><i class="bi bi-person-plus"></i> Pendaftaran</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $regActive ? 'show' : '' }} ps-3" id="registrationMenuCollapse">
                    @if($authUser->hasPermission('registration.manage'))
                        <a href="{{ route('registrations.create') }}" class="simrs-nav-link {{ request()->routeIs('registrations.create') ? 'active' : '' }}">
                            <span class="nav-left"><i class="bi bi-plus-circle"></i> Daftar Kunjungan</span>
                        </a>
                    @endif
                    <a href="{{ route('registrations.index') }}" class="simrs-nav-link {{ request()->routeIs('registrations.index') || request()->routeIs('registrations.show') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-card-list"></i> Data Kunjungan</span>
                    </a>
                    <a href="{{ route('registrations.queue') }}" class="simrs-nav-link {{ request()->routeIs('registrations.queue') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-megaphone"></i> Antrean Poli</span>
                    </a>
                </div>
            @endif
            @if($authUser->hasPermission('emr.outpatient.view'))
                <a href="{{ route('emr.outpatient.index') }}" class="simrs-nav-link {{ request()->routeIs('emr.outpatient.*') ? 'active' : '' }}">
                    <span class="nav-left"><i class="bi bi-clipboard2-pulse"></i> EMR Rawat Jalan</span>
                </a>
            @endif
            @if($authUser->hasPermission('emr.inpatient.view'))
                <a href="{{ route('emr.inpatient.index') }}" class="simrs-nav-link {{ request()->routeIs('emr.inpatient.*') ? 'active' : '' }}">
                    <span class="nav-left"><i class="bi bi-hospital-fill"></i> EMR Rawat Inap</span>
                </a>
            @endif
            @if($authUser->hasPermission('emr.igd.view'))
                <a href="{{ route('emr.igd.index') }}" class="simrs-nav-link {{ request()->routeIs('emr.igd.*') ? 'active' : '' }}">
                    <span class="nav-left"><i class="bi bi-ambulance"></i> EMR IGD</span>
                </a>
            @endif

            <div class="simrs-nav-label">Penunjang &amp; Master</div>
            @if($authUser->hasPermission('support.pharmacy.manage') || $authUser->hasPermission('support.lab.manage') || $authUser->hasPermission('support.radiology.manage'))
                @php $supportActive = request()->routeIs('support.*'); @endphp
                <a class="simrs-nav-link {{ $supportActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#supportMenuCollapse" role="button" aria-expanded="{{ $supportActive ? 'true' : 'false' }}">
                    <span class="nav-left"><i class="bi bi-capsule"></i> Penunjang Medis</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $supportActive ? 'show' : '' }} ps-3" id="supportMenuCollapse">
                    @if($authUser->hasPermission('support.pharmacy.manage'))
                        <a href="{{ route('support.pharmacy.index') }}" class="simrs-nav-link {{ request()->routeIs('support.pharmacy.*') ? 'active' : '' }}">
                            <span class="nav-left"><i class="bi bi-prescription2"></i> Farmasi &amp; Resep</span>
                        </a>
                    @endif
                    @if($authUser->hasPermission('support.lab.manage'))
                        <a href="{{ route('support.lab.index') }}" class="simrs-nav-link {{ request()->routeIs('support.lab.*') ? 'active' : '' }}">
                            <span class="nav-left"><i class="bi bi-eyedropper"></i> Laboratorium</span>
                        </a>
                    @endif
                    @if($authUser->hasPermission('support.radiology.manage'))
                        <a href="{{ route('support.radiology.index') }}" class="simrs-nav-link {{ request()->routeIs('support.radiology.*') ? 'active' : '' }}">
                            <span class="nav-left"><i class="bi bi-radioactive"></i> Radiologi</span>
                        </a>
                    @endif
                </div>
            @endif
            @if($authUser->hasPermission('master.view'))
                @php $masterActive = request()->routeIs('master.*'); @endphp
                <a class="simrs-nav-link {{ $masterActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#masterMenuCollapse" role="button" aria-expanded="{{ $masterActive ? 'true' : 'false' }}">
                    <span class="nav-left"><i class="bi bi-database"></i> Master Data</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $masterActive ? 'show' : '' }} ps-3" id="masterMenuCollapse">
                    <a href="{{ route('master.index') }}" class="simrs-nav-link {{ request()->routeIs('master.index') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-grid"></i> Ringkasan Master</span>
                    </a>
                    <a href="{{ route('master.patients.index') }}" class="simrs-nav-link {{ request()->routeIs('master.patients.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-person-vcard"></i> Data Pasien</span>
                    </a>
                    <a href="{{ route('master.doctors.index') }}" class="simrs-nav-link {{ request()->routeIs('master.doctors.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-heart-pulse"></i> Data Dokter</span>
                    </a>
                    <a href="{{ route('master.practitioners.index') }}" class="simrs-nav-link {{ request()->routeIs('master.practitioners.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-person-badge"></i> Tenaga Kesehatan</span>
                    </a>
                    <a href="{{ route('master.polyclinics.index') }}" class="simrs-nav-link {{ request()->routeIs('master.polyclinics.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-building"></i> Data Poli</span>
                    </a>
                    <a href="{{ route('master.rooms.index') }}" class="simrs-nav-link {{ request()->routeIs('master.rooms.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-door-open"></i> Ruangan &amp; Bed</span>
                    </a>
                    <a href="{{ route('master.facilities.index') }}" class="simrs-nav-link {{ request()->routeIs('master.facilities.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-hospital"></i> Fasyankes</span>
                    </a>
                    <a href="{{ route('master.medications.index') }}" class="simrs-nav-link {{ request()->routeIs('master.medications.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-capsule-pill"></i> Data Obat</span>
                    </a>
                    <a href="{{ route('master.actions.index') }}" class="simrs-nav-link {{ request()->routeIs('master.actions.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-bandaid"></i> Tindakan Medis</span>
                    </a>
                    <a href="{{ route('master.icd.index') }}" class="simrs-nav-link {{ request()->routeIs('master.icd.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-journal-medical"></i> ICD-10 &amp; ICD-9-CM</span>
                    </a>
                    <a href="{{ route('master.lab-tests.index') }}" class="simrs-nav-link {{ request()->routeIs('master.lab-tests.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-eyedropper"></i> Laboratorium</span>
                    </a>
                    <a href="{{ route('master.radiology-tests.index') }}" class="simrs-nav-link {{ request()->routeIs('master.radiology-tests.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-radioactive"></i> Radiologi</span>
                    </a>
                </div>
            @endif
            @if($authUser->hasPermission('documents.view') || $authUser->hasPermission('casemix.verify'))
                <a href="{{ route('documents.index') }}" class="simrs-nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}">
                    <span class="nav-left"><i class="bi bi-file-earmark-medical"></i> Dokumen &amp; Casemix</span>
                </a>
            @endif
            @if($authUser->hasPermission('casemix.verify'))
                @php $casemixActive = request()->routeIs('casemix.*'); @endphp
                <a class="simrs-nav-link {{ $casemixActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#casemixMenuCollapse" role="button" aria-expanded="{{ $casemixActive ? 'true' : 'false' }}">
                    <span class="nav-left"><i class="bi bi-cpu"></i> AI Casemix Analyzer</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $casemixActive ? 'show' : '' }} ps-3" id="casemixMenuCollapse">
                    <a href="{{ route('casemix.imports.index') }}" class="simrs-nav-link {{ request()->routeIs('casemix.imports.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-filetype-txt"></i> Smart TXT Parser</span>
                    </a>
                    <a href="{{ route('casemix.analysis.index') }}" class="simrs-nav-link {{ request()->routeIs('casemix.analysis.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-graph-up-arrow"></i> Analisis &amp; Pending Risk</span>
                    </a>
                    <a href="{{ route('casemix.profiles.index') }}" class="simrs-nav-link {{ request()->routeIs('casemix.profiles.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-sliders"></i> Profil Format TXT</span>
                    </a>
                </div>
            @endif
            @if($authUser->hasPermission('satusehat.view'))
                @php $ssActive = request()->routeIs('satusehat.*'); @endphp
                <a class="simrs-nav-link {{ $ssActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#satusehatMenuCollapse" role="button" aria-expanded="{{ $ssActive ? 'true' : 'false' }}">
                    <span class="nav-left"><i class="bi bi-cloud-check"></i> SATUSEHAT FHIR</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $ssActive ? 'show' : '' }} ps-3" id="satusehatMenuCollapse">
                    <a href="{{ route('satusehat.index') }}" class="simrs-nav-link {{ request()->routeIs('satusehat.index') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-activity"></i> Monitoring Pengiriman</span>
                    </a>
                    @if($authUser->hasPermission('satusehat.manage'))
                        <a href="{{ route('satusehat.config') }}" class="simrs-nav-link {{ request()->routeIs('satusehat.config') ? 'active' : '' }}">
                            <span class="nav-left"><i class="bi bi-gear"></i> Konfigurasi &amp; IHS</span>
                        </a>
                    @endif
                </div>
            @endif

            @if($authUser->hasPermission('users.view') || $authUser->hasPermission('roles.manage') || $authUser->hasPermission('audit.view'))
                <div class="simrs-nav-label">Administrasi &amp; Keamanan</div>
                @if($authUser->hasPermission('users.view'))
                    <a href="{{ route('admin.users.index') }}" class="simrs-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-people"></i> Manajemen Pengguna</span>
                    </a>
                @endif
                @if($authUser->hasPermission('roles.manage'))
                    <a href="{{ route('admin.roles.index') }}" class="simrs-nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-shield-lock"></i> Role &amp; Hak Akses</span>
                    </a>
                @endif
                @if($authUser->hasPermission('audit.view'))
                    <a href="{{ route('admin.audit-logs.index') }}" class="simrs-nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-journal-text"></i> Audit Trail</span>
                    </a>
                @endif
                @if($authUser->hasPermission('system.backup'))
                    <a href="{{ route('management.system.index') }}" class="simrs-nav-link {{ request()->routeIs('management.system.*') ? 'active' : '' }}">
                        <span class="nav-left"><i class="bi bi-hdd-stack"></i> Backup &amp; API SIMRS</span>
                    </a>
                @endif
            @endif
        </nav>
    </aside>

    <!-- Main Area -->
    <div class="simrs-main">
        <header class="simrs-topbar">
            <div class="d-flex align-items-center gap-2">
                <button id="sidebarToggleBtn" type="button" class="btn btn-outline-secondary btn-sm" title="Toggle Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-md-flex align-items-center gap-2">
                    <span class="fw-semibold text-primary">{{ $hospitalName }}</span>
                    <span class="badge bg-light text-secondary border">Kode: {{ $hospitalCode }}</span>
                    <span class="badge {{ $satusehatEnv === 'PRODUCTION' ? 'bg-success' : 'bg-warning text-dark' }}">
                        SATUSEHAT: {{ $satusehatEnv }}
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span id="simrsLiveClock" class="small text-muted d-none d-lg-inline"></span>

                @if($authUser->hasPermission('notifications.view'))
                    @php
                        $notifSummary = \Illuminate\Support\Facades\Schema::hasTable('notifications')
                            ? app(\App\Services\NotificationCenterService::class)->getHeaderSummary()
                            : ['unread_count' => 0, 'critical_count' => 0, 'items' => collect()];
                    @endphp
                    <div class="dropdown">
                        <button class="btn btn-light border position-relative py-1 px-2" type="button" data-bs-toggle="dropdown" title="Pusat Notifikasi RS">
                            <i class="bi bi-bell text-primary"></i>
                            @if($notifSummary['unread_count'] > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                                    {{ $notifSummary['unread_count'] }}
                                </span>
                            @endif
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width: 340px;">
                            <li class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small text-dark">Peringatan &amp; Notifikasi RS</span>
                                <span class="badge bg-danger-subtle text-danger">{{ $notifSummary['unread_count'] }} aktif</span>
                            </li>
                            @forelse($notifSummary['items'] as $n)
                                <li>
                                    <a class="dropdown-item py-2 border-bottom text-wrap" href="{{ $n->action_url ?: route('management.notifications.index') }}">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="badge {{ $n->priority === 'critical' ? 'bg-danger' : ($n->priority === 'high' ? 'bg-warning text-dark' : 'bg-info text-dark') }}">{{ strtoupper($n->priority) }}</span>
                                            <small class="text-muted" style="font-size:0.7rem;">{{ $n->responsible_unit }}</small>
                                        </div>
                                        <div class="fw-semibold small text-dark">{{ $n->title }}</div>
                                    </a>
                                </li>
                            @empty
                                <li class="px-3 py-3 text-center text-muted small">Tidak ada peringatan aktif.</li>
                            @endforelse
                            <li class="p-2 text-center">
                                <a href="{{ route('management.notifications.index') }}" class="btn btn-primary btn-sm w-100">Buka Pusat Notifikasi</a>
                            </li>
                        </ul>
                    </div>
                @endif

                <div class="dropdown">
                    <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown">
                        <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 0.82rem;">
                            {{ strtoupper(substr($authUser->name, 0, 1)) }}
                        </span>
                        <span class="text-start lh-1 d-none d-sm-inline">
                            <span class="d-block fw-semibold" style="font-size: 0.82rem;">{{ $authUser->name }}</span>
                            <small class="text-muted" style="font-size: 0.72rem;">{{ $authUser->role?->name ?? 'Pengguna' }}</small>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small">{{ $authUser->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $authUser->username }} &bull; {{ $authUser->unit_name ?? '-' }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('profile.show') }}">
                                <i class="bi bi-person-badge me-2 text-primary"></i> Profil &amp; Ubah Password
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="simrs-content">
            @yield('content')
        </main>

        <footer class="simrs-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; {{ date('Y') }} {{ $hospitalName }} — Sistem Informasi Rekam Medis Elektronik (SIMRS EMR)</span>
            <span>Session Timeout Otomatis: {{ config('session.lifetime') }} menit &bull; Laravel {{ app()->version() }}</span>
        </footer>
    </div>
</div>

<!-- Toast Notifications -->
<div id="simrsToastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    @if(session('success'))
        <div class="toast simrs-auto-toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-check-circle me-1"></i> {{ session('success') }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="toast simrs-auto-toast align-items-center text-bg-danger border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    @endif
    @if(session('warning'))
        <div class="toast simrs-auto-toast align-items-center text-bg-warning border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-exclamation-circle me-1"></i> {{ session('warning') }}</div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    @endif
</div>

<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
<script src="{{ asset('js/simrs.js') }}"></script>
@stack('scripts')
</body>
</html>
