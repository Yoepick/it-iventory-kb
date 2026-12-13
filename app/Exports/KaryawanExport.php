<?php

namespace App\Exports;

use App\Models\Karyawan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class KaryawanExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return Karyawan::query()
            ->filter($this->filters)
            ->orderBy('nik')
            ->get();
    }

    public function headings(): array
    {
        return [
            'NIK',
            'Nama Karyawan',
            'L/P',
            'Tanggal Lahir',
            'Departemen',
            'Jabatan',
            'Username',
            'Email',
            'No. HP',
            'Login Aktif',
            'Status',
        ];
    }

    /** @param Karyawan $emp */
    public function map($emp): array
    {
        return [
            $emp->nik,
            $emp->nama,
            $emp->jenis_kelamin ?? '-',
            optional($emp->tanggal_lahir)->format('Y-m-d') ?? '-',
            $emp->departemen ?? '-',
            $emp->jabatan ?? '-',
            $emp->username ?? '-',
            $emp->email ?? '-',
            $emp->no_hp ?? '-',
            $emp->is_login_enabled ? 'Ya' : 'Tidak',
            strtoupper((string) $emp->status),
        ];
    }
}