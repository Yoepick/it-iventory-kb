<?php

namespace App\Exports;

use App\Models\SalesOrder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesOrderExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return SalesOrder::query()
            ->with(['customer', 'currencyMaster', 'items', 'warehouse'])
            ->filter($this->filters)
            ->orderByDesc('so_date')
            ->orderByDesc('id')
            ->get()
            ->flatMap(function (SalesOrder $so) {
                if ($so->items->isEmpty()) {
                    return [[
                        'so' => $so,
                        'item' => null,
                    ]];
                }

                return $so->items->map(fn ($item) => [
                    'so' => $so,
                    'item' => $item,
                ]);
            });
    }

    public function headings(): array
    {
        return [
            'No. SO',
            'No. PO Pembeli',
            'Kode Pelanggan',
            'Nama Pelanggan',
            'Tanggal SO',
            'Target Kirim',
            'Gudang / Zona',
            'BC Keluar',
            'SKU Barang Jadi',
            'Nama Barang Jadi',
            'Kode BOM',
            'Qty Order',
            'Satuan',
            'Harga Satuan',
            'Subtotal',
            'Mata Uang',
            'Kurs ke IDR',
            'Status SO',
        ];
    }

    /** @param array{so: SalesOrder, item: \App\Models\SalesOrderItem|null} $row */
    public function map($row): array
    {
        $so = $row['so'];
        $item = $row['item'];
        $rate = (float) ($so->currencyMaster?->exchange_rate_to_idr ?? ($so->currency === 'IDR' ? 1 : 0));

        return [
            $so->so_number,
            $so->customer_po_number ?? '-',
            $so->customer?->code ?? '-',
            $so->customer_name_label,
            optional($so->so_date)->format('Y-m-d') ?? '-',
            optional($so->delivery_date)->format('Y-m-d') ?? '-',
            $so->warehouse ? ($so->warehouse->code . ' - ' . $so->warehouse->name) : '-',
            $so->bc_doc_code ?? '-',
            $item ? $item->finished_good_sku : '-',
            $item ? $item->item_name : '(Belum ada item)',
            $item ? ($item->bom_code ?? '-') : '-',
            $item ? (float) $item->qty : 0,
            $item ? $item->unit : '-',
            $item ? (float) $item->unit_price : 0,
            $item ? (float) $item->line_total : 0,
            $so->currency,
            $rate,
            $so->status_label,
        ];
    }
}