<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
</head>
<body>
<table border="1" cellspacing="0" cellpadding="4">
    <thead>
    <tr>
        <th colspan="{{ max(1, count($headers)) }}" style="background:#0a2e5c;color:#ffffff;font-size:14px;">
            {{ $hospitalName }} — {{ $title }}
        </th>
    </tr>
    <tr>
        <th colspan="{{ max(1, count($headers)) }}" style="background:#e8f1ff;color:#0a2e5c;font-size:11px;">
            Dicetak: {{ $generatedAt }}
        </th>
    </tr>
    <tr>
        @foreach($headers as $header)
            <th style="background:#0d47a1;color:#ffffff;">{{ $header }}</th>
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
            <td colspan="{{ max(1, count($headers)) }}">Tidak ada data.</td>
        </tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
