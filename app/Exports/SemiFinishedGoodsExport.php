<?php

namespace App\Exports;

use App\Models\SemiFinishedGood;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SemiFinishedGoodsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return SemiFinishedGood::query()
            ->filter($this->filters)
            ->orderBy('sku')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode / SKU SFG',
            'Nama Barang Setengah Jadi',
            'Spesifikasi',
            'HS Code',
            'Tahap Proses',
            'Satuan',
            'Metode Stok',
            'Min Stok',
            'Safety Stok',
            'Standar Biaya',
            'Mata Uang',
            'Status',
        ];
    }

    /** @param SemiFinishedGood $item */
    public function map($item): array
    {
        return [
            $item->sku,
            $item->name,
            $item->specification ?? '-',
            $item->hs_code ?? '-',
            $item->process_stage_label,
            strtoupper($item->unit),
            $item->valuation_method,
            (float) $item->min_stock,
            (float) $item->safety_stock,
            (float) $item->standard_cost,
            strtoupper($item->currency_code),
            $item->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}