@php
    $filter = $filter ?? [];
    $periodMode = $filter['period_mode'] ?? 'month';
    $actionUrl = $actionUrl ?? url()->current();
    $exportBaseUrl = $exportBaseUrl ?? null;
    $showUnitFilter = $showUnitFilter ?? true;
    $polyclinics = $polyclinics ?? collect();
    $departments = $departments ?? collect();
@endphp

<div class="card mb-3 no-print">
    <div class="card-body py-2 px-3">
        <form method="GET" action="{{ $actionUrl }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Mode Periode</label>
                <select name="period_mode" class="form-select form-select-sm" data-period-mode-select>
                    <option value="day" {{ $periodMode === 'day' ? 'selected' : '' }}>Harian</option>
                    <option value="month" {{ $periodMode === 'month' ? 'selected' : '' }}>Bulanan</option>
                    <option value="year" {{ $periodMode === 'year' ? 'selected' : '' }}>Tahunan</option>
                    <option value="custom" {{ $periodMode === 'custom' ? 'selected' : '' }}>Rentang Tanggal</option>
                </select>
            </div>

            <div class="col-6 col-md-2" data-period-field="day">
                <label class="form-label small fw-semibold mb-1">Tanggal</label>
                <input type="date" name="date" class="form-control form-control-sm" value="{{ $filter['date'] ?? date('Y-m-d') }}">
            </div>

            <div class="col-6 col-md-2" data-period-field="month">
                <label class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="month" class="form-select form-select-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int) ($filter['month'] ?? date('n')) === $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <div class="col-6 col-md-1" data-period-field="month,year">
                <label class="form-label small fw-semibold mb-1">Tahun</label>
                <input type="number" name="year" class="form-control form-control-sm" min="2020" max="2035" value="{{ $filter['year'] ?? date('Y') }}">
            </div>

            <div class="col-6 col-md-2" data-period-field="custom">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filter['date_from'] ?? date('Y-m-01') }}">
            </div>

            <div class="col-6 col-md-2" data-period-field="custom">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filter['date_to'] ?? date('Y-m-d') }}">
            </div>

            @if($showUnitFilter && $polyclinics->isNotEmpty())
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Unit / Poli</label>
                    <select name="polyclinic_id" class="form-select form-select-sm">
                        <option value="">Semua Unit/Poli</option>
                        @foreach($polyclinics as $poly)
                            <option value="{{ $poly->id }}" {{ (int) ($filter['polyclinic_id'] ?? 0) === $poly->id ? 'selected' : '' }}>
                                {{ $poly->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @elseif($showUnitFilter && $departments->isNotEmpty())
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Unit / Departemen</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">Semua Departemen</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (int) ($filter['department_id'] ?? 0) === $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            {{ $extraFields ?? '' }}

            <div class="col-auto d-flex flex-wrap gap-1 ms-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Terapkan Filter
                </button>
                <a href="{{ $actionUrl }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @if($exportBaseUrl && auth()->user()->hasPermission('reports.export'))
                    @php $qs = http_build_query(request()->query()); @endphp
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-download me-1"></i> Export
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ $exportBaseUrl }}?format=excel&{{ $qs }}"><i class="bi bi-file-earmark-excel text-success me-2"></i>Export Excel (.xls)</a></li>
                            <li><a class="dropdown-item" href="{{ $exportBaseUrl }}?format=csv&{{ $qs }}"><i class="bi bi-filetype-csv text-primary me-2"></i>Export CSV</a></li>
                            <li><a class="dropdown-item" href="{{ $exportBaseUrl }}?format=pdf&{{ $qs }}"><i class="bi bi-file-earmark-pdf text-danger me-2"></i>Export PDF</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><button type="button" class="dropdown-item" onclick="window.print()"><i class="bi bi-printer me-2"></i>Cetak Halaman</button></li>
                        </ul>
                    </div>
                @else
                    <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i> Cetak
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
