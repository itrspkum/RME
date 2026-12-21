<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .hdr { border-bottom: 2px solid #0a2e5c; padding-bottom: 6px; margin-bottom: 10px; }
        .hdr h2 { margin: 0; color: #0a2e5c; font-size: 14px; }
        .hdr p { margin: 2px 0 0; color: #475569; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th { background-color: #0a2e5c; color: #ffffff; padding: 5px 6px; text-align: left; font-size: 9px; border: 1px solid #cbd5e1; }
        td { padding: 4px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background-color: #f8fafc; }
    </style>
</head>
<body>
<div class="hdr">
    <h2>{{ $hospitalName }} — {{ $title }}</h2>
    @if(!empty($subtitle))
        <p>{{ $subtitle }}</p>
    @endif
    <p>Dicetak otomatis oleh Sistem Informasi Manajemen Rumah Sakit (SIMRS) pada {{ $generatedAt }}</p>
</div>
<table>
    <thead>
    <tr>
        @foreach($headers as $header)
            <th>{{ $header }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @forelse($rows as $row)
        <tr>
            @foreach($row as $cell)
                <td>{{ is_scalar($cell) || $cell === null ? $cell : json_encode($cell) }}</td>
            @endforeach
        </tr>
    @empty
        <tr>
            <td colspan="{{ max(1, count($headers)) }}" style="text-align:center;">Tidak ada data untuk periode ini.</td>
        </tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
