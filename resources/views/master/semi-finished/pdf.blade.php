<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master Barang Setengah Jadi</title>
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
    <h2>MASTER BARANG SETENGAH JADI (SFG) — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $items->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>SKU</th>
                <th>Nama Barang Setengah Jadi</th>
                <th>HS Code</th>
                <th>Tahap Proses</th>
                <th>Satuan</th>
                <th>Min Stok</th>
                <th>Standar Biaya</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->sku }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->hs_code ?? '-' }}</td>
                    <td>{{ $item->process_stage_label }}</td>
                    <td>{{ $item->unit }} ({{ $item->valuation_method }})</td>
                    <td>{{ number_format((float) $item->min_stock, 2, '.', ',') }}</td>
                    <td>{{ $item->currency_code }} {{ number_format((float) $item->standard_cost, 2, '.', ',') }}</td>
                    <td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center;">Tidak ada data barang setengah jadi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>