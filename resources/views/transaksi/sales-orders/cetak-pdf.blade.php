<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sales Order - {{ $salesOrder->so_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 18px 22px;
            line-height: 1.4;
        }
        .header {
            display: table;
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-left {
            display: table-cell;
            vertical-align: top;
            width: 62%;
        }
        .header-right {
            display: table-cell;
            vertical-align: top;
            width: 38%;
            text-align: right;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 3px 0;
            letter-spacing: 0.4px;
        }
        .doc-sub {
            font-size: 9px;
            color: #475569;
            margin: 0;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-draft { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .badge-pending { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .badge-approved { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-locked { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }

        .meta-grid {
            display: table;
            width: 100%;
            margin-bottom: 14px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
        }
        .meta-col {
            display: table-cell;
            width: 50%;
            padding: 8px 10px;
            vertical-align: top;
        }
        .meta-col:first-child {
            border-right: 1px solid #cbd5e1;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
            font-size: 9.5px;
        }
        .meta-label {
            width: 38%;
            color: #64748b;
            font-weight: bold;
        }
        .meta-val {
            width: 62%;
            color: #0f172a;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.items-table th {
            background: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 7px;
            font-size: 9px;
            border: 1px solid #0f172a;
        }
        table.items-table td {
            padding: 6px 7px;
            border: 1px solid #cbd5e1;
            font-size: 9px;
            vertical-align: top;
        }
        table.items-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }

        .summary-box {
            width: 42%;
            margin-left: auto;
            border: 1px solid #cbd5e1;
            margin-bottom: 14px;
        }
        .summary-box td {
            padding: 5px 8px;
            font-size: 9.5px;
            border-bottom: 1px solid #e2e8f0;
        }
        .summary-box tr:last-child td {
            border-bottom: none;
            background: #f1f5f9;
            font-weight: bold;
            font-size: 10px;
        }

        .notes-box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 7px 10px;
            border-radius: 4px;
            margin-bottom: 14px;
            font-size: 9px;
        }
        .notes-title {
            font-weight: bold;
            color: #334155;
            margin-bottom: 3px;
        }

        .sign-grid {
            display: table;
            width: 100%;
            margin-top: 12px;
            border-collapse: separate;
            border-spacing: 8px 0;
        }
        .sign-col {
            display: table-cell;
            width: 25%;
            border: 1px solid #cbd5e1;
            padding: 7px;
            text-align: center;
            vertical-align: top;
            font-size: 8.5px;
        }
        .sign-role {
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .sign-status {
            color: #475569;
            font-size: 8px;
            min-height: 24px;
        }
        .sign-name {
            margin-top: 26px;
            border-top: 1px solid #94a3b8;
            padding-top: 3px;
            font-weight: bold;
            color: #0f172a;
        }
        .footer {
            margin-top: 14px;
            font-size: 8px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    @php
        $currencyCode = $salesOrder->currency ?: 'USD';
        $symbol = $salesOrder->currencyMaster?->symbol ?: ($currencyCode . ' ');
        $statusClass = match($salesOrder->status) {
            'locked' => 'badge-locked',
            'approved' => 'badge-approved',
            'pending_approval' => 'badge-pending',
            default => 'badge-draft',
        };
        $statusText = match($salesOrder->status) {
            'locked' => 'LOCKED (TERKUNCI)',
            'approved' => 'APPROVED (DISETUJUI)',
            'pending_approval' => 'PENDING APPROVAL',
            default => 'DRAFT',
        };
    @endphp

    <div class="header">
        <div class="header-left">
            <p class="doc-title">SALES ORDER (SO)</p>
            <p class="doc-sub">Dokumen Pesanan Penjualan &amp; Baseline Kawasan Berikat</p>
        </div>
        <div class="header-right">
            <span class="badge {{ $statusClass }}">{{ $statusText }}</span>
            <div style="margin-top: 5px; font-size: 11px; font-weight: bold;">{{ $salesOrder->so_number }}</div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-col">
            <table class="meta-table">
                <tr>
                    <td class="meta-label">Customer</td>
                    <td class="meta-val bold">{{ $salesOrder->customer_name ?? ($salesOrder->customer?->name ?? '-') }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Kode Customer</td>
                    <td class="meta-val">{{ $salesOrder->customer?->code ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">No. PO Customer</td>
                    <td class="meta-val">{{ $salesOrder->customer_po_number ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Mata Uang</td>
                    <td class="meta-val">{{ $currencyCode }}</td>
                </tr>
            </table>
        </div>
        <div class="meta-col">
            <table class="meta-table">
                <tr>
                    <td class="meta-label">Tanggal SO</td>
                    <td class="meta-val">{{ $salesOrder->so_date ? \Illuminate\Support\Carbon::parse($salesOrder->so_date)->format('d/m/Y') : '-' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Tgl. Pengiriman</td>
                    <td class="meta-val">{{ $salesOrder->delivery_date ? \Illuminate\Support\Carbon::parse($salesOrder->delivery_date)->format('d/m/Y') : '-' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Gudang</td>
                    <td class="meta-val">{{ $salesOrder->warehouse ? ($salesOrder->warehouse->code . ' - ' . $salesOrder->warehouse->name) : '-' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Dokumen BC</td>
                    <td class="meta-val">{{ $salesOrder->bc_doc_code ? ($salesOrder->bc_doc_code . ($salesOrder->customsCode?->name ? ' - ' . $salesOrder->customsCode->name : '')) : '-' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">#</th>
                <th style="width: 15%;">SKU Barang Jadi</th>
                <th style="width: 25%;">Nama Barang Jadi</th>
                <th style="width: 13%;">Kode BOM</th>
                <th style="width: 9%;" class="text-right">Qty</th>
                <th style="width: 8%;" class="text-center">Satuan</th>
                <th style="width: 12%;" class="text-right">Harga Satuan</th>
                <th style="width: 14%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($salesOrder->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="bold">{{ $item->finished_good_sku }}</td>
                    <td>
                        {{ $item->item_name ?: ($item->finishedGood?->name ?? '-') }}
                        @if(!empty($item->remarks))
                            <div style="font-size: 8px; color: #64748b;">Ket: {{ $item->remarks }}</div>
                        @endif
                    </td>
                    <td>{{ $item->bom_code ?: ($item->bomHeader?->bom_code ?? '-') }}</td>
                    <td class="text-right">{{ number_format((float) $item->qty, 2, '.', ',') }}</td>
                    <td class="text-center">{{ $item->unit }}</td>
                    <td class="text-right">{{ $symbol }}{{ number_format((float) $item->unit_price, 2, '.', ',') }}</td>
                    <td class="text-right bold">{{ $symbol }}{{ number_format((float) $item->line_total, 2, '.', ',') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Tidak ada item barang jadi pada Sales Order ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="summary-box">
        <tr>
            <td>Total Kuantitas (Qty)</td>
            <td class="text-right">{{ number_format((float) $salesOrder->total_qty, 2, '.', ',') }}</td>
        </tr>
        <tr>
            <td>Total Nilai ({{ $currencyCode }})</td>
            <td class="text-right">{{ $symbol }}{{ number_format((float) $salesOrder->total_amount, 2, '.', ',') }}</td>
        </tr>
    </table>

    @if(!empty($salesOrder->notes) || !empty($salesOrder->rejection_reason))
        <div class="notes-box">
            @if(!empty($salesOrder->notes))
                <div class="notes-title">Catatan / Keterangan:</div>
                <div>{{ $salesOrder->notes }}</div>
            @endif
            @if(!empty($salesOrder->rejection_reason))
                <div class="notes-title" style="margin-top: 5px; color: #991b1b;">Catatan Revisi / Pengembalian Terakhir:</div>
                <div style="color: #991b1b;">{{ $salesOrder->rejection_reason }}</div>
            @endif
        </div>
    @endif

    <div class="sign-grid">
        <div class="sign-col">
            <div class="sign-role">Diajukan Oleh</div>
            <div class="sign-status">
                {{ $salesOrder->submitted_at ? \Illuminate\Support\Carbon::parse($salesOrder->submitted_at)->format('d/m/Y H:i') : 'Belum diajukan' }}
            </div>
            <div class="sign-name">{{ $salesOrder->submittedBy?->nama ?? $salesOrder->submittedBy?->name ?? '-' }}</div>
        </div>
        <div class="sign-col">
            <div class="sign-role">Approval Tahap 1</div>
            <div class="sign-status">
                {{ $salesOrder->approved_l1_at ? ('Disetujui: ' . \Illuminate\Support\Carbon::parse($salesOrder->approved_l1_at)->format('d/m/Y H:i')) : 'Menunggu / Belum' }}
            </div>
            <div class="sign-name">{{ $salesOrder->approvedL1By?->nama ?? $salesOrder->approvedL1By?->name ?? '-' }}</div>
        </div>
        <div class="sign-col">
            <div class="sign-role">Approval Tahap 2</div>
            <div class="sign-status">
                {{ $salesOrder->approved_l2_at ? ('Disetujui: ' . \Illuminate\Support\Carbon::parse($salesOrder->approved_l2_at)->format('d/m/Y H:i')) : 'Menunggu / Belum' }}
            </div>
            <div class="sign-name">{{ $salesOrder->approvedL2By?->nama ?? $salesOrder->approvedL2By?->name ?? '-' }}</div>
        </div>
        <div class="sign-col">
            <div class="sign-role">Penguncian (Lock)</div>
            <div class="sign-status">
                {{ $salesOrder->locked_at ? ('Terkunci: ' . \Illuminate\Support\Carbon::parse($salesOrder->locked_at)->format('d/m/Y H:i')) : 'Belum dikunci' }}
            </div>
            <div class="sign-name">{{ $salesOrder->lockedBy?->nama ?? $salesOrder->lockedBy?->name ?? '-' }}</div>
        </div>
    </div>

    <div class="footer">
        Dicetak oleh: {{ $printedBy }} pada {{ $printedAt }} — Dokumen ini dihasilkan otomatis oleh sistem IT Inventory Kawasan Berikat.
    </div>
</body>
</html>