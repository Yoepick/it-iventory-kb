<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master Karyawan</title>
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
    <h2>MASTER KARYAWAN — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total data: {{ $employees->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIK</th>
                <th>Nama Karyawan</th>
                <th>Departemen</th>
                <th>Jabatan</th>
                <th>Username</th>
                <th>Tgl Lahir</th>
                <th>Login</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($employees as $i => $emp)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $emp->nik }}</td>
                    <td>{{ $emp->nama }}</td>
                    <td>{{ $emp->departemen ?? '-' }}</td>
                    <td>{{ $emp->jabatan ?? '-' }}</td>
                    <td>{{ $emp->username ?? '-' }}</td>
                    <td>{{ optional($emp->tanggal_lahir)->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $emp->is_login_enabled ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>{{ ucfirst((string) $emp->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center;">Tidak ada data karyawan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>