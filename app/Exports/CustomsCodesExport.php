<?php

namespace App\Exports;

use App\Models\CustomsCode;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomsCodesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return CustomsCode::query()
            ->filter($this->filters)
            ->orderBy('category')
            ->orderBy('code')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kategori',
            'Kode',
            'Uraian / Nama Dokumen',
            'Arus Dokumen',
            'Catatan Tarif / Ketentuan',
            'Keterangan',
            'Status',
        ];
    }

    /** @param CustomsCode $item */
    public function map($item): array
    {
        return [
            $item->category_label,
            $item->code,
            $item->name,
            $item->direction_label,
            $item->tariff_note ?? '-',
            $item->description ?? '-',
            $item->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}