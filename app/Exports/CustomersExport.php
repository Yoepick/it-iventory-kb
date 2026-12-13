<?php

namespace App\Exports;

use App\Models\Customer;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomersExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return Customer::query()
            ->filter($this->filters)
            ->orderBy('code')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Kode Pelanggan',
            'Nama Pelanggan / Buyer',
            'Tipe Pelanggan',
            'NPWP / Tax ID',
            'Negara',
            'Mata Uang',
            'Kontak Person',
            'Telepon',
            'Email',
            'Alamat',
            'Status',
        ];
    }

    /** @param Customer $customer */
    public function map($customer): array
    {
        return [
            $customer->code,
            $customer->name,
            $customer->customer_type_label,
            $customer->npwp_or_tax_id ?? '-',
            $customer->country,
            strtoupper($customer->currency_code),
            $customer->contact_person ?? '-',
            $customer->phone ?? '-',
            $customer->email ?? '-',
            $customer->address ?? '-',
            $customer->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}