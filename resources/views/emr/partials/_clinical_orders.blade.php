@php
    $canWriteOrders = $canOrder ?? false;
    $diagDetails = $encounter->diagnosis?->details ?? collect();
    $procedures = $encounter->procedures ?? collect();
    $prescriptions = $encounter->prescriptions ?? collect();
    $labOrders = $encounter->laboratoryOrders ?? collect();
    $radOrders = $encounter->radiologyOrders ?? collect();
    $uid = 'co' . $encounter->id;
@endphp

<div class="card mt-3">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold"><i class="bi bi-journal-plus me-1 text-primary"></i> Diagnosis (ICD-10), Tindakan (ICD-9-CM), Resep &amp; Penunjang</span>
        <ul class="nav nav-pills nav-sm gap-1" role="tablist">
            <li class="nav-item"><button class="nav-link active py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#{{ $uid }}Diag" type="button">Diagnosis ({{ $diagDetails->count() }})</button></li>
            <li class="nav-item"><button class="nav-link py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#{{ $uid }}Proc" type="button">Tindakan ({{ $procedures->count() }})</button></li>
            <li class="nav-item"><button class="nav-link py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#{{ $uid }}Rx" type="button">Resep ({{ $prescriptions->count() }})</button></li>
            <li class="nav-item"><button class="nav-link py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#{{ $uid }}Lab" type="button">Lab ({{ $labOrders->count() }})</button></li>
            <li class="nav-item"><button class="nav-link py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#{{ $uid }}Rad" type="button">Radiologi ({{ $radOrders->count() }})</button></li>
        </ul>
    </div>

    <div class="card-body small">
        <div class="tab-content">
            <!-- 1. Diagnosis ICD-10 -->
            <div class="tab-pane fade show active" id="{{ $uid }}Diag">
                @if($canWriteOrders)
                    <form method="POST" action="{{ route('emr.orders.diagnoses.store', $encounter) }}" class="row g-2 align-items-end mb-3 p-2 bg-light rounded border">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label fw-semibold mb-1">Kode ICD-10 *</label>
                            <select name="icd10_id" class="form-select form-select-sm" required>
                                <option value="">- Pilih Diagnosis ICD-10 -</option>
                                @foreach($catalogIcd10 as $icd)
                                    <option value="{{ $icd->id }}">{{ $icd->code }} — {{ $icd->name_id ?: $icd->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold mb-1">Jenis</label>
                            <select name="diagnosis_type" class="form-select form-select-sm">
                                <option value="primary">Primer (Utama)</option>
                                <option value="secondary">Sekunder</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Catatan Klinis</label>
                            <input type="text" name="clinical_notes" class="form-control form-control-sm" placeholder="Opsional">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
                        </div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead><tr><th>Tipe</th><th>Kode ICD-10</th><th>Nama Diagnosis</th><th>Catatan</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @forelse($diagDetails as $d)
                                <tr>
                                    <td><span class="badge {{ $d->diagnosis_type === 'primary' ? 'bg-primary' : 'bg-secondary' }}">{{ $d->diagnosis_type === 'primary' ? 'Primer' : 'Sekunder' }}</span></td>
                                    <td><code>{{ $d->icd10_code }}</code></td>
                                    <td class="fw-semibold">{{ $d->icd10_name }}</td>
                                    <td>{{ $d->clinical_notes ?? '-' }}</td>
                                    <td class="text-end">
                                        @if($canWriteOrders)
                                            <form method="POST" action="{{ route('emr.orders.diagnoses.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Hapus diagnosis {{ $d->icd10_code }}?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-2">Belum ada diagnosis ICD-10.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. Procedures & ICD-9-CM -->
            <div class="tab-pane fade" id="{{ $uid }}Proc">
                @if($canWriteOrders)
                    <form method="POST" action="{{ route('emr.orders.procedures.store', $encounter) }}" class="row g-2 align-items-end mb-3 p-2 bg-light rounded border">
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label fw-semibold mb-1">Tindakan Master RS</label>
                            <select name="medical_action_id" class="form-select form-select-sm">
                                <option value="">- Pilih Tindakan (Opsional) -</option>
                                @foreach($catalogActions as $act)
                                    <option value="{{ $act->id }}">{{ $act->name }} (Rp {{ number_format((float) $act->tariff, 0, ',', '.') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold mb-1">Kode Prosedur ICD-9-CM</label>
                            <select name="icd9cm_id" class="form-select form-select-sm">
                                <option value="">- Pilih ICD-9-CM (Opsional) -</option>
                                @foreach($catalogIcd9cm as $icd9)
                                    <option value="{{ $icd9->id }}">{{ $icd9->code }} — {{ $icd9->name_id ?: $icd9->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold mb-1">Jumlah</label>
                            <input type="number" name="quantity" value="1" min="1" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
                        </div>
                        <div class="col-md-6"><input type="text" name="procedure_name" class="form-control form-control-sm" placeholder="Nama tindakan custom (jika tidak memilih master)"></div>
                        <div class="col-md-6"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan tindakan"></div>
                    </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead><tr><th>ICD-9-CM</th><th>Nama Tindakan</th><th>Qty</th><th>Total Tarif</th><th>Pelaksana</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @forelse($procedures as $proc)
                                <tr>
                                    <td><code>{{ $proc->icd9cm_code ?? '-' }}</code></td>
                                    <td class="fw-semibold">{{ $proc->procedure_name }}<div class="text-muted">{{ $proc->notes }}</div></td>
                                    <td>{{ $proc->quantity }}</td>
                                    <td>Rp {{ number_format((float) $proc->total_tariff, 0, ',', '.') }}</td>
                                    <td>{{ $proc->performedBy?->name ?? '-' }}</td>
                                    <td class="text-end">
                                        @if($canWriteOrders)
                                            <form method="POST" action="{{ route('emr.orders.procedures.destroy', $proc) }}" class="d-inline" onsubmit="return confirm('Hapus tindakan ini?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-2">Belum ada tindakan medis.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Electronic Prescription -->
            <div class="tab-pane fade" id="{{ $uid }}Rx">
                @if($canWriteOrders)
                    <form method="POST" action="{{ route('emr.orders.prescriptions.store', $encounter) }}" class="mb-3 p-2 bg-light rounded border">
                        @csrf
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">Buat Resep Elektronik Baru</span>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="{{ $uid }}AddRxRow">+ Baris Obat</button>
                        </div>
                        <div id="{{ $uid }}RxRows" class="vstack gap-2 mb-2">
                            <div class="row g-2 rx-row">
                                <div class="col-md-4">
                                    <select name="items[0][medication_id]" class="form-select form-select-sm" required>
                                        <option value="">- Pilih Obat -</option>
                                        @foreach($catalogMedications as $med)
                                            <option value="{{ $med->id }}">{{ $med->name }} (Stok: {{ $med->stock }} {{ $med->unit }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2"><input type="text" name="items[0][frequency]" class="form-control form-control-sm" placeholder="Aturan pakai (3x1) *" required></div>
                                <div class="col-md-2"><input type="text" name="items[0][route]" value="Oral" class="form-control form-control-sm" placeholder="Rute"></div>
                                <div class="col-md-2"><input type="number" name="items[0][quantity]" value="10" min="1" class="form-control form-control-sm" placeholder="Jumlah *" required></div>
                                <div class="col-md-2"><input type="text" name="items[0][instructions]" class="form-control form-control-sm" placeholder="Sesudah makan"></div>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-9"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan resep untuk farmasi"></div>
                            <div class="col-md-3"><button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-send me-1"></i>Kirim Resep ke Farmasi</button></div>
                        </div>
                    </form>
                @endif

                @forelse($prescriptions as $rx)
                    <div class="border rounded p-2 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div><code>{{ $rx->prescription_number }}</code> &bull; {{ $rx->prescribed_at?->format('d/m/Y H:i') }}</div>
                            <span class="badge bg-{{ $rx->statusBadgeColor() }}">{{ strtoupper($rx->status) }}</span>
                        </div>
                        <ul class="mb-0 ps-3">
                            @foreach($rx->details as $det)
                                <li><strong>{{ $det->medication_name }}</strong> — {{ $det->frequency }} ({{ $det->route }}), Qty: {{ $det->quantity }} {{ $det->instructions ? "({$det->instructions})" : '' }}</li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <div class="text-center text-muted py-2">Belum ada resep elektronik.</div>
                @endforelse
            </div>

            <!-- 4. Laboratory Order -->
            <div class="tab-pane fade" id="{{ $uid }}Lab">
                @if($canWriteOrders)
                    <form method="POST" action="{{ route('emr.orders.lab.store', $encounter) }}" class="mb-3 p-2 bg-light rounded border">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Pilih Pemeriksaan Laboratorium (Ctrl/Shift untuk pilih banyak) *</label>
                                <select name="test_ids[]" class="form-select form-select-sm" multiple size="4" required>
                                    @foreach($catalogLabTests as $lt)
                                        <option value="{{ $lt->id }}">[{{ $lt->category }}] {{ $lt->name }} (Rp {{ number_format((float) $lt->tariff, 0, ',', '.') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-1">Prioritas</label>
                                <select name="priority" class="form-select form-select-sm mb-2">
                                    <option value="routine">Rutin</option>
                                    <option value="cito">CITO (Segera)</option>
                                </select>
                                <label class="form-label fw-semibold mb-1">Catatan Klinis</label>
                                <input type="text" name="clinical_notes" class="form-control form-control-sm" placeholder="Indikasi lab">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-eyedropper me-1"></i>Kirim Order Lab</button>
                            </div>
                        </div>
                    </form>
                @endif

                @forelse($labOrders as $lo)
                    <div class="border rounded p-2 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div><code>{{ $lo->order_number }}</code> <span class="badge {{ $lo->priority === 'cito' ? 'bg-danger' : 'bg-light text-dark border' }}">{{ strtoupper($lo->priority) }}</span></div>
                            <span class="badge bg-{{ $lo->statusBadgeColor() }}">{{ strtoupper($lo->status) }}</span>
                        </div>
                        <ul class="mb-0 ps-3">
                            @foreach($lo->results as $res)
                                <li>
                                    <strong>{{ $res->test_name }}</strong>:
                                    @if($res->result_value !== null)
                                        <span class="{{ $res->is_abnormal ? 'text-danger fw-bold' : 'text-success fw-semibold' }}">{{ $res->result_value }} {{ $res->unit }}</span>
                                        <span class="text-muted">(Normal: {{ $res->normal_range ?? '-' }})</span>
                                    @else
                                        <span class="text-muted">Menunggu hasil</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <div class="text-center text-muted py-2">Belum ada order laboratorium.</div>
                @endforelse
            </div>

            <!-- 5. Radiology Order -->
            <div class="tab-pane fade" id="{{ $uid }}Rad">
                @if($canWriteOrders)
                    <form method="POST" action="{{ route('emr.orders.radiology.store', $encounter) }}" class="mb-3 p-2 bg-light rounded border">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold mb-1">Pilih Pemeriksaan Radiologi *</label>
                                <select name="test_ids[]" class="form-select form-select-sm" multiple size="4" required>
                                    @foreach($catalogRadTests as $rt)
                                        <option value="{{ $rt->id }}">[{{ $rt->modality }}] {{ $rt->name }} (Rp {{ number_format((float) $rt->tariff, 0, ',', '.') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-1">Prioritas</label>
                                <select name="priority" class="form-select form-select-sm mb-2">
                                    <option value="routine">Rutin</option>
                                    <option value="cito">CITO (Segera)</option>
                                </select>
                                <label class="form-label fw-semibold mb-1">Indikasi Klinis</label>
                                <input type="text" name="clinical_indication" class="form-control form-control-sm" placeholder="Klinis / dugaan">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-radioactive me-1"></i>Kirim Order Radiologi</button>
                            </div>
                        </div>
                    </form>
                @endif

                @forelse($radOrders as $ro)
                    <div class="border rounded p-2 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div><code>{{ $ro->order_number }}</code> <span class="badge {{ $ro->priority === 'cito' ? 'bg-danger' : 'bg-light text-dark border' }}">{{ strtoupper($ro->priority) }}</span></div>
                            <span class="badge bg-{{ $ro->statusBadgeColor() }}">{{ strtoupper($ro->status) }}</span>
                        </div>
                        @foreach($ro->results as $rr)
                            <div class="mt-1">
                                <strong>[{{ $rr->modality }}] {{ $rr->test_name }}</strong>
                                @if($rr->impression)
                                    <div class="text-dark">Kesan: {{ $rr->impression }}</div>
                                @else
                                    <span class="text-muted"> — Menunggu expertise</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @empty
                    <div class="text-center text-muted py-2">Belum ada order radiologi.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@if($canWriteOrders)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    let rxIdx = 1;
    const container = document.getElementById('{{ $uid }}RxRows');
    const addBtn = document.getElementById('{{ $uid }}AddRxRow');
    if (addBtn && container) {
        addBtn.addEventListener('click', () => {
            const firstRow = container.querySelector('.rx-row');
            if (!firstRow) return;
            const clone = firstRow.cloneNode(true);
            clone.querySelectorAll('select, input').forEach((el) => {
                if (el.name) {
                    el.name = el.name.replace(/items\[\d+\]/, `items[${rxIdx}]`);
                }
                if (el.tagName === 'INPUT' && el.name.includes('[frequency]')) el.value = '';
                if (el.tagName === 'INPUT' && el.name.includes('[instructions]')) el.value = '';
            });
            container.appendChild(clone);
            rxIdx++;
        });
    }
});
</script>
@endpush
@endif
