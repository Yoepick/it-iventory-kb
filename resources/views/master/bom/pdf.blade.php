<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master BOM</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h2 { margin: 0 0 4px 0; font-size: 15px; }
        .meta { font-size: 9px; color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 7px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h2>MASTER BILL OF MATERIALS (BOM) — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total BOM: {{ $boms->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode & Versi</th>
                <th>Produk Induk</th>
                <th>Output</th>
                <th>Komponen Penyusun (Qty Bersih, Scrap, Qty Kotor)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($boms as $i => $bom)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $bom->bom_code }} ({{ $bom->version }})</td>
                    <td>{{ $bom->parent_sku }} - {{ $bom->parent_name }} [{{ $bom->parent_type_label }}]</td>
                    <td>{{ number_format((float) $bom->output_qty, 2, '.', ',') }} {{ $bom->output_unit }}</td>
                    <td>
                        @forelse ($bom->items as $comp)
                            <div>
                                [{{ $comp->component_type_label }}] {{ $comp->component_sku }} - {{ $comp->component_name }}:
                                {{ rtrim(rtrim(number_format((float) $comp->qty_per_unit, 4, '.', ','), '0'), '.') ?: '0' }} {{ $comp->unit }}
                                (Scrap {{ rtrim(rtrim(number_format((float) $comp->scrap_factor_pct, 2, '.', ','), '0'), '.') }}%
                                -> Gross {{ rtrim(rtrim(number_format($comp->gross_qty, 4, '.', ','), '0'), '.') ?: '0' }} {{ $comp->unit }})
                            </div>
                        @empty
                            -
                        @endforelse
                    </td>
                    <td>{{ $bom->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">Tidak ada data Master BOM.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>