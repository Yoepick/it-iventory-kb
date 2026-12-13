<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Sales Order (Marketing)</title>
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
    <h2>LAPORAN SALES ORDER (MARKETING) — IT INVENTORY KAWASAN BERIKAT</h2>
    <div class="meta">Dicetak pada: {{ $printedAt }} | Total Sales Order: {{ $salesOrders->count() }}</div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No. SO & PO</th>
                <th>Pelanggan</th>
                <th>Tgl SO / Kirim</th>
                <th>BC Keluar</th>
                <th>Rincian Item Barang Jadi (FG)</th>
                <th>Total Qty & Nilai</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($salesOrders as $i => $so)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $so->so_number }}</strong><br>
                        PO: {{ $so->customer_po_number ?? '-' }}
                    </td>
                    <td>
                        {{ $so->customer_name_label }}
                        @if ($so->customer)
                            <br><small>({{ $so->customer->code }} · {{ strtoupper((string) $so->customer->customer_type) }})</small>
                        @endif
                    </td>
                    <td>
                        SO: {{ optional($so->so_date)->format('d/m/Y') }}<br>
                        Kirim: {{ optional($so->delivery_date)->format('d/m/Y') ?? '-' }}
                    </td>
                    <td>{{ $so->bc_doc_code ?? '-' }}</td>
                    <td>
                        @forelse ($so->items as $it)
                            <div>
                                • {{ $it->finished_good_sku }} - {{ $it->item_name }}:
                                <strong>{{ rtrim(rtrim(number_format((float) $it->qty, 4, '.', ','), '0'), '.') ?: '0' }}</strong> {{ $it->unit }}
                                @if ($it->bom_code)
                                    (BOM: {{ $it->bom_code }})
                                @endif
                            </div>
                        @empty
                            -
                        @endforelse
                    </td>
                    <td>
                        Qty: {{ rtrim(rtrim(number_format((float) $so->total_qty, 4, '.', ','), '0'), '.') ?: '0' }}<br>
                        Nilai: {{ $so->currency }} {{ number_format((float) $so->total_amount, 2, '.', ',') }}
                    </td>
                    <td>{{ $so->status_label }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center;">Tidak ada data Sales Order.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>