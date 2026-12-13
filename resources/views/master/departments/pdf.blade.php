<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Master Departemen & Jabatan</title>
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
    <h2>MASTER DEPARTEMEN & JABATAN — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total departemen: {{ $departments->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Dept</th>
                <th>Departemen</th>
                <th>Daftar Jabatan di Departemen</th>
                <th>Status Dept</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($departments as $i => $dept)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $dept->code }}</td>
                    <td>{{ $dept->name }}</td>
                    <td>
                        @forelse ($dept->positions as $pos)
                            <div>• [{{ $pos->code }}] {{ $pos->name }} (Lv.{{ $pos->level_order }} - {{ $pos->is_active ? 'Aktif' : 'Nonaktif' }})</div>
                        @empty
                            -
                        @endforelse
                    </td>
                    <td>{{ $dept->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center;">Tidak ada data departemen.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>