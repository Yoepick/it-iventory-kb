@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard IT Inventory Kawasan Berikat')
@section('page_subtitle', 'Ringkasan Master Data, Alur Transaksi, dan Kesiapan Ekspor PDF / Excel')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Pelanggan & Supplier</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">
                {{ ($stats['customers'] ?? 0) + ($stats['suppliers'] ?? 0) }}
            </div>
            <div class="mt-1 text-xs text-slate-500">
                {{ $stats['customers'] ?? 0 }} Pelanggan • {{ $stats['suppliers'] ?? 0 }} Supplier
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Bahan Baku (RM)</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['raw_materials'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-slate-500">Terhubung HS Code & Dokumen BC</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Barang Setengah Jadi & Jadi</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">
                {{ ($stats['semi_finished'] ?? 0) + ($stats['finished_goods'] ?? 0) }}
            </div>
            <div class="mt-1 text-xs text-slate-500">
                {{ $stats['semi_finished'] ?? 0 }} SFG • {{ $stats['finished_goods'] ?? 0 }} FG
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Karyawan & Master BOM</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">
                {{ ($stats['employees'] ?? 0) + ($stats['boms'] ?? 0) }}
            </div>
            <div class="mt-1 text-xs text-slate-500">
                {{ $stats['employees'] ?? 0 }} Karyawan • {{ $stats['boms'] ?? 0 }} BOM
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="text-base font-semibold text-slate-900 mb-3">Akses Cepat Master Data</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            @php
                $masters = [
                    ['Master Pelanggan', 'Data buyer ekspor & lokal (TLDDP), NPWP, mata uang', 'master.customers.index'],
                    ['Master Supplier', 'Pemasok impor (BC 2.3) & lokal (BC 4.0)', 'master.suppliers.index'],
                    ['Master Bahan Baku', 'Kode RM, spesifikasi, HS Code, satuan, batas stok', 'master.raw-materials.index'],
                    ['Master Barang Setengah Jadi', 'Kode SFG, tahap proses, gudang setengah jadi', 'master.semi-finished.index'],
                    ['Master Barang Jadi', 'Kode FG, satuan jual, acuan Sales Order & BOM', 'master.finished-goods.index'],
                    ['Master Karyawan', 'NIK, nama, bagian/departemen, jabatan, status aktif', 'master.employees.index'],
                ];
            @endphp
            @foreach ($masters as [$title, $desc, $routeName])
                <a href="{{ \Illuminate\Support\Facades\Route::has($routeName) ? route($routeName) : '#' }}" class="rounded-xl border border-slate-200 p-4 hover:border-indigo-400 hover:bg-indigo-50/30 transition block">
                    <div class="text-sm font-semibold text-slate-900">{{ $title }}</div>
                    <div class="mt-1 text-xs text-slate-500">{{ $desc }}</div>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection