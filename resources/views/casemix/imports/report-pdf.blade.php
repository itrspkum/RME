<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Parsing TXT — {{ $import->import_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h2 { margin: 0 0 4px 0; font-size: 16px; color: #0d6efd; }
        .meta { margin-bottom: 12px; font-size: 10px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; }
        th { background: #f3f4f6; font-weight: bold; }
        .badge-valid { color: #198754; font-weight: bold; }
        .badge-warning { color: #997404; font-weight: bold; }
        .badge-error { color: #dc3545; font-weight: bold; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h2>Laporan Hasil Parsing Smart TXT Parser E-Klaim</h2>
    <div class="meta">
        Kode Import: <strong>{{ $import->import_code }}</strong> |
        File: <strong>{{ $import->original_filename }}</strong> |
        Format: <strong>{{ $import->detected_format }}</strong> |
        Encoding: <strong>{{ $import->encoding }}</strong> |
        Versi: <strong>{{ $import->detected_version ?? '-' }}</strong><br>
        Diunggah Oleh: {{ $import->uploader?->name ?? '-' }} |
        Selesai: {{ $import->completed_at?->format('d/m/Y H:i:s') ?? '-' }}
    </div>

    <table>
        <tr>
            <th>Total Baris</th>
            <th>Total Record</th>
            <th>Klaim Teridentifikasi</th>
            <th>Valid (Hijau)</th>
            <th>Warning (Kuning)</th>
            <th>Error (Merah)</th>
        </tr>
        <tr>
            <td>{{ number_format($import->total_lines) }}</td>
            <td>{{ number_format($import->total_records) }}</td>
            <td>{{ number_format($import->identified_claims_count) }}</td>
            <td class="badge-valid">{{ number_format($import->valid_count) }}</td>
            <td class="badge-warning">{{ number_format($import->warning_count) }}</td>
            <td class="badge-error">{{ number_format($import->error_count) }}</td>
        </tr>
    </table>

    @if($topErrors->isNotEmpty())
        <h3>Ringkasan Temuan Validasi</h3>
        <table>
            <thead>
                <tr>
                    <th>Severity</th>
                    <th>Kode</th>
                    <th>Jumlah</th>
                    <th>Pesan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topErrors as $err)
                    <tr>
                        <td>{{ $err->severity }}</td>
                        <td>{{ $err->error_code }}</td>
                        <td>{{ $err->total }}</td>
                        <td>{{ $err->sample_message }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h3>Sampel Klaim Hasil Parsing (Maksimal 50 Record)</h3>
    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th>No. SEP</th>
                <th>Nama Pasien</th>
                <th>Pelayanan</th>
                <th>Diag. Utama</th>
                <th>INA-CBG</th>
                <th class="text-right">Tarif INA-CBG</th>
                <th class="text-right">Tarif RS</th>
                <th>Pending Risk</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sampleClaims as $claim)
                <tr>
                    <td>{{ $claim->validation_status }}</td>
                    <td>{{ $claim->nomor_sep ?? '-' }}</td>
                    <td>{{ $claim->nama_pasien ?? '-' }}</td>
                    <td>{{ $claim->jenis_pelayanan ?? '-' }}</td>
                    <td>{{ $claim->diagnosis_utama ?? '-' }}</td>
                    <td>{{ $claim->kode_inacbg ?? '-' }}</td>
                    <td class="text-right">{{ $claim->tarif_inacbg !== null ? number_format((float) $claim->tarif_inacbg, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $claim->tarif_rs !== null ? number_format((float) $claim->tarif_rs, 0, ',', '.') : '-' }}</td>
                    <td>{{ $claim->analysis ? strtoupper($claim->analysis->pending_risk_level) . ' (' . $claim->analysis->pending_risk_score . ')' : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
