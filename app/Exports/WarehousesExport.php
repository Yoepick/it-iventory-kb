<?php

namespace App\Exports;

use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class WarehousesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return Warehouse::query()
            ->filter($this->filters)
            ->orderBy('code')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode Gudang / Zona',
            'Nama Gudang / Zona',
            'Tipe Zona',
            'Lokasi Fisik',
            'Kapasitas',
            'PIC / Penanggung Jawab',
            'Keterangan',
            'Status',
        ];
    }

    /** @param Warehouse $warehouse */
    public function map($warehouse): array
    {
        return [
            $warehouse->code,
            $warehouse->name,
            $warehouse->zone_type_label,
            $warehouse->location_detail ?? '-',
            $warehouse->capacity_info ?? '-',
            $warehouse->pic_name ?? '-',
            $warehouse->description ?? '-',
            $warehouse->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}