<?php

namespace App\Exports;

use App\Models\RawMaterial;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RawMaterialsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return RawMaterial::query()
            ->filter($this->filters)
            ->orderBy('sku')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode / SKU',
            'Nama Bahan Baku',
            'Spesifikasi',
            'HS Code',
            'Asal / Dokumen BC',
            'Satuan',
            'Metode Stok',
            'Min Stok',
            'Safety Stok',
            'Standar Biaya',
            'Mata Uang',
            'Status',
        ];
    }

    /** @param RawMaterial $material */
    public function map($material): array
    {
        return [
            $material->sku,
            $material->name,
            $material->specification ?? '-',
            $material->hs_code ?? '-',
            $material->origin_type_label,
            strtoupper($material->unit),
            $material->valuation_method,
            (float) $material->min_stock,
            (float) $material->safety_stock,
            (float) $material->standard_cost,
            strtoupper($material->currency_code),
            $material->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}