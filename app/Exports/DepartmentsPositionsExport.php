<?php

namespace App\Exports;

use App\Models\Department;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DepartmentsPositionsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly array $filters = []
    ) {}

    public function collection(): Collection
    {
        return Department::query()
            ->with('positions')
            ->filter($this->filters)
            ->orderBy('code')
            ->get()
            ->flatMap(function (Department $dept) {
                if ($dept->positions->isEmpty()) {
                    return [[
                        'dept' => $dept,
                        'pos' => null,
                    ]];
                }

                return $dept->positions->map(fn ($pos) => [
                    'dept' => $dept,
                    'pos' => $pos,
                ]);
            });
    }

    public function headings(): array
    {
        return [
            'Kode Departemen',
            'Nama Departemen',
            'Keterangan Departemen',
            'Status Departemen',
            'Kode Jabatan',
            'Nama Jabatan',
            'Level',
            'Status Jabatan',
        ];
    }

    /** @param array{dept: Department, pos: \App\Models\Position|null} $row */
    public function map($row): array
    {
        $dept = $row['dept'];
        $pos = $row['pos'];

        return [
            $dept->code,
            $dept->name,
            $dept->description ?? '-',
            $dept->is_active ? 'Aktif' : 'Nonaktif',
            $pos ? $pos->code : '-',
            $pos ? $pos->name : '(Belum ada jabatan)',
            $pos ? 'Level ' . $pos->level_order : '-',
            $pos ? ($pos->is_active ? 'Aktif' : 'Nonaktif') : '-',
        ];
    }
}