<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master HS Code & Jenis BC</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h2 { margin: 0 0 4px 0; font-size: 15px; }
        .meta { font-size: 9px; color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 7px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h2>MASTER HS CODE & JENIS BC — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $codes->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kategori</th>
                <th>Kode</th>
                <th>Uraian / Nama Dokumen</th>
                <th>Arus</th>
                <th>Catatan Tarif / Ketentuan</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($codes as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->category_label }}</td>
                    <td>{{ $item->code }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->direction_label }}</td>
                    <td>{{ $item->tariff_note ?? '-' }}</td>
                    <td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">Tidak ada data HS Code / Jenis BC.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>