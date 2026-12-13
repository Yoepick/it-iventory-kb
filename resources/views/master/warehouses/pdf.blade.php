<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master Gudang & Zona</title>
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
    <h2>MASTER GUDANG & ZONA — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $warehouses->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Gudang / Zona</th>
                <th>Tipe Zona</th>
                <th>Lokasi Fisik</th>
                <th>Kapasitas</th>
                <th>PIC</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($warehouses as $i => $warehouse)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $warehouse->code }}</td>
                    <td>{{ $warehouse->name }}</td>
                    <td>{{ $warehouse->zone_type_label }}</td>
                    <td>{{ $warehouse->location_detail ?? '-' }}</td>
                    <td>{{ $warehouse->capacity_info ?? '-' }}</td>
                    <td>{{ $warehouse->pic_name ?? '-' }}</td>
                    <td>{{ $warehouse->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center;">Tidak ada data gudang / zona.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>