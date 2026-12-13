<?php

namespace App\Exports;

use App\Models\BomHeader;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BomExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return BomHeader::query()
            ->with('items')
            ->filter($this->filters)
            ->orderBy('bom_code')
            ->get()
            ->flatMap(function (BomHeader $header) {
                if ($header->items->isEmpty()) {
                    return [[
                        'header' => $header,
                        'item' => null,
                    ]];
                }

                return $header->items->map(fn ($item) => [
                    'header' => $header,
                    'item' => $item,
                ]);
            });
    }

    public function headings(): array
    {
        return [
            'Kode BOM',
            'Versi',
            'Tipe Induk',
            'SKU Induk',
            'Nama Produk Induk',
            'Output BOM',
            'Tipe Komponen',
            'SKU Komponen',
            'Nama Komponen',
            'Qty Bersih',
            'Scrap (%)',
            'Qty Kotor (Gross)',
            'Satuan',
            'Status BOM',
        ];
    }

    /** @param array{header: BomHeader, item: \App\Models\BomItem|null} $row */
    public function map($row): array
    {
        $header = $row['header'];
        $item = $row['item'];

        return [
            $header->bom_code,
            $header->version,
            $header->parent_type_label,
            $header->parent_sku,
            $header->parent_name,
            (float) $header->output_qty . ' ' . $header->output_unit,
            $item ? $item->component_type_label : '-',
            $item ? $item->component_sku : '-',
            $item ? $item->component_name : '(Belum ada komponen)',
            $item ? (float) $item->qty_per_unit : 0,
            $item ? (float) $item->scrap_factor_pct : 0,
            $item ? round($item->gross_qty, 6) : 0,
            $item ? $item->unit : '-',
            $header->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}