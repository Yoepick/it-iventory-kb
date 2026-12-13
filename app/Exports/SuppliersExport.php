<?php

namespace App\Exports;

use App\Models\Supplier;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SuppliersExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return Supplier::query()
            ->filter($this->filters)
            ->orderBy('code')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode Supplier',
            'Nama Supplier / Vendor',
            'Tipe Pemasok',
            'NPWP / Tax ID',
            'Negara',
            'Mata Uang',
            'Lead Time (Hari)',
            'Kontak Person',
            'Telepon',
            'Email',
            'Alamat',
            'Status',
        ];
    }

    /** @param Supplier $supplier */
    public function map($supplier): array
    {
        return [
            $supplier->code,
            $supplier->name,
            $supplier->supplier_type_label,
            $supplier->npwp_or_tax_id ?? '-',
            $supplier->country,
            strtoupper($supplier->currency_code),
            (int) $supplier->lead_time_days,
            $supplier->contact_person ?? '-',
            $supplier->phone ?? '-',
            $supplier->email ?? '-',
            $supplier->address ?? '-',
            $supplier->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}