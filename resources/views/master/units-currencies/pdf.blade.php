<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $mode === 'units' ? 'Master Satuan' : 'Master Mata Uang' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h2 { margin: 0 0 4px 0; font-size: 15px; }
        .meta { font-size: 9px; color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h2>{{ $mode === 'units' ? 'MASTER SATUAN (UNITS)' : 'MASTER MATA UANG (CURRENCIES)' }} — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $rows->count() }}</div>

    @if ($mode === 'units')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Satuan</th>
                    <th>Faktor Konversi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $row->code }}</td>
                        <td>{{ $row->name }}</td>
                        <td>{{ rtrim(rtrim(number_format((float) $row->factor_to_base, 6, '.', ','), '0'), '.') ?: '1' }}</td>
                        <td>{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align: center;">Tidak ada data satuan.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Mata Uang</th>
                    <th>Simbol</th>
                    <th>Kurs ke IDR</th>
                    <th>Base</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $row->code }}</td>
                        <td>{{ $row->name }}</td>
                        <td>{{ $row->symbol }}</td>
                        <td>Rp {{ number_format((float) $row->exchange_rate_to_idr, 4, '.', ',') }}</td>
                        <td>{{ $row->is_base ? 'Base' : '-' }}</td>
                        <td>{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align: center;">Tidak ada data mata uang.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</body>
</html>