<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master Pelanggan</title>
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
    <h2>MASTER PELANGGAN — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $customers->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Pelanggan</th>
                <th>Tipe</th>
                <th>Negara</th>
                <th>Kurs</th>
                <th>NPWP / Tax ID</th>
                <th>Kontak</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($customers as $i => $customer)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $customer->code }}</td>
                    <td>{{ $customer->name }}</td>
                    <td>{{ $customer->customer_type_label }}</td>
                    <td>{{ $customer->country }}</td>
                    <td>{{ $customer->currency_code }}</td>
                    <td>{{ $customer->npwp_or_tax_id ?? '-' }}</td>
                    <td>{{ $customer->contact_person ?? '-' }} {{ $customer->phone ? '(' . $customer->phone . ')' : '' }}</td>
                    <td>{{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center;">Tidak ada data pelanggan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>