<?php

namespace App\Exports;

use App\Models\FinishedGood;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class FinishedGoodsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return FinishedGood::query()
            ->filter($this->filters)
            ->orderBy('sku')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode / SKU FG',
            'Nama Barang Jadi',
            'Spesifikasi',
            'HS Code',
            'Tujuan / Dokumen BC',
            'Satuan',
            'Metode Stok',
            'Min Stok',
            'Safety Stok',
            'Harga Standar',
            'Mata Uang',
            'Status',
        ];
    }

    /** @param FinishedGood $item */
    public function map($item): array
    {
        return [
            $item->sku,
            $item->name,
            $item->specification ?? '-',
            $item->hs_code ?? '-',
            $item->destination_type_label,
            strtoupper($item->unit),
            $item->valuation_method,
            (float) $item->min_stock,
            (float) $item->safety_stock,
            (float) $item->standard_price,
            strtoupper($item->currency_code),
            $item->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}