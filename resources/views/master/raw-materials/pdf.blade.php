<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master Bahan Baku</title>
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
    <h2>MASTER BAHAN BAKU (RM) — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $materials->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>SKU</th>
                <th>Nama Bahan Baku</th>
                <th>HS Code</th>
                <th>Asal / BC</th>
                <th>Satuan</th>
                <th>Min Stok</th>
                <th>Standar Biaya</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($materials as $i => $material)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $material->sku }}</td>
                    <td>{{ $material->name }}</td>
                    <td>{{ $material->hs_code ?? '-' }}</td>
                    <td>{{ $material->origin_type_label }}</td>
                    <td>{{ $material->unit }} ({{ $material->valuation_method }})</td>
                    <td>{{ number_format((float) $material->min_stock, 2, '.', ',') }}</td>
                    <td>{{ $material->currency_code }} {{ number_format((float) $material->standard_cost, 2, '.', ',') }}</td>
                    <td>{{ $material->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center;">Tidak ada data bahan baku.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>