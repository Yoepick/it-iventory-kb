<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master Supplier</title>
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
    <h2>MASTER SUPPLIER — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $suppliers->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Supplier</th>
                <th>Tipe</th>
                <th>Negara</th>
                <th>Kurs</th>
                <th>Lead Time</th>
                <th>NPWP / Tax ID</th>
                <th>Kontak</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($suppliers as $i => $supplier)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $supplier->code }}</td>
                    <td>{{ $supplier->name }}</td>
                    <td>{{ $supplier->supplier_type_label }}</td>
                    <td>{{ $supplier->country }}</td>
                    <td>{{ $supplier->currency_code }}</td>
                    <td>{{ $supplier->lead_time_days }} hari</td>
                    <td>{{ $supplier->npwp_or_tax_id ?? '-' }}</td>
                    <td>{{ $supplier->contact_person ?? '-' }} {{ $supplier->phone ? '(' . $supplier->phone . ')' : '' }}</td>
                    <td>{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center;">Tidak ada data supplier.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>