<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SPK - {{ $workOrder->wo_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #f1f5f9; text-align: left; font-size: 10px; }
        .text-right { text-align: right; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">SURAT PERINTAH KERJA (WORK ORDER / SPK)</div>
        <div>No. SPK: <strong class="mono">{{ $workOrder->wo_number }}</strong> | Status: <strong>{{ $workOrder->status_label }}</strong></div>
    </div>

    <table>
        <tr>
            <th width="20%">Referensi SO</th>
            <td width="30%" class="mono">{{ $workOrder->salesOrder?->so_number ?? '-' }}</td>
            <th width="20%">Tanggal SPK</th>
            <td width="30%">{{ optional($workOrder->wo_date)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <th>Pelanggan</th>
            <td>{{ $workOrder->salesOrder?->customer?->name ?? $workOrder->salesOrder?->customer_name ?? '-' }}</td>
            <th>Target Selesai</th>
            <td>{{ optional($workOrder->target_date)->format('d/m/Y') ?? '-' }}</td>
        </tr>
        <tr>
            <th>Lini Produksi</th>
            <td>{{ $workOrder->production_line ?? '-' }}</td>
            <th>Batch</th>
            <td class="mono">{{ $workOrder->batch_code ?? '-' }}</td>
        </tr>
        <tr>
            <th>Barang Jadi</th>
            <td><strong class="mono">{{ $workOrder->finished_good_sku }}</strong> — {{ $workOrder->item_name }}</td>
            <th>Target Qty</th>
            <td class="mono"><strong>{{ number_format((float) $workOrder->target_qty, 2) }} {{ $workOrder->unit }}</strong></td>
        </tr>
    </table>

    <h4 style="margin-top:16px; margin-bottom:4px;">Daftar Kebutuhan Material (BOM: {{ $workOrder->bom_code ?? '-' }})</h4>
    <table>
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="18%">SKU Material</th>
                <th>Nama Bahan Baku / Penolong</th>
                <th width="14%" class="text-right">Qty / Unit</th>
                <th width="10%" class="text-right">Scrap %</th>
                <th width="18%" class="text-right">Total Kebutuhan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($workOrder->materials as $idx => $mat)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="mono">{{ $mat->material_sku }}</td>
                    <td>{{ $mat->material_name }}</td>
                    <td class="text-right mono">{{ number_format((float) $mat->qty_per_unit, 4) }}</td>
                    <td class="text-right mono">{{ number_format((float) $mat->scrap_factor_pct, 2) }}%</td>
                    <td class="text-right mono"><strong>{{ number_format((float) $mat->required_qty, 4) }} {{ $mat->unit }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($workOrder->notes)
        <p style="margin-top:12px;"><strong>Catatan Produksi:</strong> {{ $workOrder->notes }}</p>
    @endif

    <table style="margin-top:28px;">
        <tr>
            <th style="text-align:center;">Dibuat Oleh (PPIC)</th>
            <th style="text-align:center;">Disetujui / Dirilis</th>
            <th style="text-align:center;">Diterima Produksi</th>
        </tr>
        <tr>
            <td style="height:55px; text-align:center; vertical-align:bottom;">{{ $workOrder->createdBy?->nama ?? $printedBy }}</td>
            <td style="height:55px; text-align:center; vertical-align:bottom;">{{ $workOrder->releasedBy?->nama ?? '-' }}</td>
            <td style="height:55px; text-align:center; vertical-align:bottom;">____________________</td>
        </tr>
    </table>
</body>
</html>