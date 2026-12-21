<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $docTitle ?? 'Dokumen Medis' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
        .header { border-bottom: 2px solid #0a2e5c; padding-bottom: 8px; margin-bottom: 14px; }
        .hospital-name { font-size: 16px; font-weight: bold; color: #0a2e5c; margin: 0; }
        .hospital-sub { font-size: 10px; color: #475569; margin: 2px 0 0; }
        .doc-title { text-align: center; font-size: 14px; font-weight: bold; text-transform: uppercase; margin: 10px 0 12px; color: #0f172a; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 3px 6px; vertical-align: top; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.grid th, table.grid td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; vertical-align: top; }
        table.grid th { background-color: #f1f5f9; font-weight: bold; color: #0f172a; }
        .section { margin-bottom: 10px; }
        .section-title { font-weight: bold; background-color: #e8f1ff; color: #0a2e5c; padding: 4px 8px; border-left: 3px solid #0d6efd; margin-bottom: 5px; }
        .box { border: 1px solid #cbd5e1; padding: 7px 9px; white-space: pre-line; }
        .signature { margin-top: 24px; width: 100%; }
        .signature td { width: 50%; vertical-align: top; text-align: center; }
        .footer-note { margin-top: 18px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="hospital-name">{{ $hospital['name'] }}</p>
        <p class="hospital-sub">Kode Fasyankes: {{ $hospital['code'] }} &bull; {{ $hospital['address'] }} &bull; Telp: {{ $hospital['phone'] }}</p>
    </div>

    <div class="doc-title">{{ $docTitle ?? 'DOKUMEN REKAM MEDIS' }}</div>

    @yield('pdf-body')

    <div class="footer-note">
        Dicetak dari Sistem Informasi Rekam Medis Elektronik (SIMRS EMR) pada {{ now()->format('d/m/Y H:i') }} WIB. Dokumen ini bersifat rahasia medis sesuai Permenkes No. 24 Tahun 2022.
    </div>
</body>
</html>
