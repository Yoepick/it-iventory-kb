@extends('layouts.app')

@section('title', 'Master Bahan Baku')
@section('page_title', 'Master Bahan Baku')
@section('page_subtitle', 'Kelola kode RM, HS Code, asal dokumen BC, satuan, mata uang, dan batas stok minimum')

@section('content')
@php
    $defaultUnit = optional($units->first())->code ?? 'KG';
    $defaultCurrency = optional($currencies->first())->code ?? 'USD';
@endphp

<div
    x-data="{
        defaultUnit: @js($defaultUnit),
        defaultCurrency: @js($defaultCurrency),
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.raw-materials.store') }}',
        form: {
            sku: '',
            name: '',
            specification: '',
            hs_code: '',
            origin_type: 'import',
            unit: @js($defaultUnit),
            valuation_method: 'FIFO',
            min_stock: 0,
            safety_stock: 0,
            standard_cost: 0,
            currency_code: @js($defaultCurrency),
            is_active: true,
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.raw-materials.store') }}';
            this.form = {
                sku: '',
                name: '',
                specification: '',
                hs_code: '',
                origin_type: 'import',
                unit: this.defaultUnit,
                valuation_method: 'FIFO',
                min_stock: 0,
                safety_stock: 0,
                standard_cost: 0,
                currency_code: this.defaultCurrency,
                is_active: true,
            };
            this.modalOpen = true;
        },
        openEdit(material, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.form = {
                sku: material.sku ?? '',
                name: material.name ?? '',
                specification: material.specification ?? '',
                hs_code: material.hs_code ?? '',
                origin_type: material.origin_type ?? 'import',
                unit: material.unit ?? this.defaultUnit,
                valuation_method: material.valuation_method ?? 'FIFO',
                min_stock: material.min_stock ?? 0,
                safety_stock: material.safety_stock ?? 0,
                standard_cost: material.standard_cost ?? 0,
                currency_code: material.currency_code ?? this.defaultCurrency,
                is_active: Boolean(material.is_active),
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan Asal Bahan Baku --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Bahan Baku</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Impor (BC 2.3)</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['import'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Lokal / TLDDP (BC 4.0)</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['local'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Antar-TPB (BC 2.7)</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['tpb'] }}</div>
        </div>
    </div>

    {{-- Validasi Error --}}
    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
            <div class="font-semibold mb-1">Periksa kembali inputan Anda:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Toolbar Filter & Aksi --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Master Bahan Baku (RM)</h2>
                <p class="text-xs text-slate-500">Digunakan pada perhitungan BOM, Purchase Order (PO), penerimaan GRN, dan mutasi gudang bahan baku.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.raw-materials.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.raw-materials.export.pdf', request()->query()) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 transition"
                >
                    Preview PDF
                </a>
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer"
                >
                    + Tambah Bahan Baku
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.raw-materials.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari SKU, nama, HS Code..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="origin" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Asal / BC</option>
                <option value="import" @selected(($filters['origin'] ?? '') === 'import')>Impor (BC 2.3)</option>
                <option value="local" @selected(($filters['origin'] ?? '') === 'local')>Lokal / TLDDP (BC 4.0)</option>
                <option value="tpb" @selected(($filters['origin'] ?? '') === 'tpb')>Antar-TPB (BC 2.7)</option>
            </select>

            <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Status</option>
                <option value="1" @selected(($filters['status'] ?? '') === '1')>Aktif</option>
                <option value="0" @selected(($filters['status'] ?? '') === '0')>Nonaktif</option>
            </select>

            <select
                name="per_page"
                onchange="this.form.submit()"
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >
                @foreach ($allowedPerPage ?? [10, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 10) === $size)>
                        Tampil {{ $size }} / hal
                    </option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 transition cursor-pointer">
                    Filter
                </button>
                <a href="{{ route('master.raw-materials.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Data Bahan Baku --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">SKU</th>
                        <th class="py-3 px-4">Nama Bahan Baku</th>
                        <th class="py-3 px-4">HS Code</th>
                        <th class="py-3 px-4">Asal / BC</th>
                        <th class="py-3 px-4">Satuan</th>
                        <th class="py-3 px-4">Min / Safety</th>
                        <th class="py-3 px-4">Standar Biaya</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($materials as $material)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">
                                {{ $material->sku }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900">{{ $material->name }}</div>
                                @if ($material->specification)
                                    <div class="text-xs text-slate-500">{{ $material->specification }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700 whitespace-nowrap">
                                {{ $material->hs_code ?? '-' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @php
                                    $badgeClass = match ($material->origin_type) {
                                        'import' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'local' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'tpb' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badgeClass }}">
                                    {{ $material->origin_type_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 whitespace-nowrap">
                                <span class="font-semibold text-slate-900">{{ $material->unit }}</span>
                                <span class="text-slate-400">({{ $material->valuation_method }})</span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 whitespace-nowrap">
                                <div>Min: <span class="font-semibold">{{ rtrim(rtrim(number_format((float) $material->min_stock, 4, '.', ','), '0'), '.') ?: '0' }}</span></div>
                                <div class="text-slate-400">Safety: {{ rtrim(rtrim(number_format((float) $material->safety_stock, 4, '.', ','), '0'), '.') ?: '0' }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs font-semibold text-slate-800 whitespace-nowrap">
                                {{ $material->currency_code }} {{ rtrim(rtrim(number_format((float) $material->standard_cost, 4, '.', ','), '0'), '.') ?: '0' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($material->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click='openEdit(@json($material), "{{ route('master.raw-materials.update', $material) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.raw-materials.destroy', $material) }}"
                                        onsubmit="return confirm('Hapus data bahan baku {{ $material->name }}?')"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 px-4 text-center text-sm text-slate-500">
                                Belum ada data bahan baku. Klik <strong>+ Tambah Bahan Baku</strong> untuk menambah data baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($materials->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $materials->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $materials->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $materials->total() }}</span>
                    data bahan baku
                    (Halaman <span class="font-semibold text-slate-900">{{ $materials->currentPage() }}</span> / {{ $materials->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($materials->hasPages())
                <div>
                    {{ $materials->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Bahan Baku --}}
    <div
        x-show="modalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div
            @click.outside="modalOpen = false"
            class="bg-white rounded-2xl border border-slate-200 w-full max-w-2xl shadow-xl overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Bahan Baku Baru' : 'Edit Data Bahan Baku'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode / SKU *</label>
                        <input type="text" name="sku" x-model="form.sku" required placeholder="RM-001" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Bahan Baku *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Nama Material" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">HS Code</label>
                        <input type="text" name="hs_code" x-model="form.hs_code" placeholder="5903.20.90" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Asal / Dokumen BC *</label>
                        <select name="origin_type" x-model="form.origin_type" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="import">Impor (BC 2.3)</option>
                            <option value="local">Lokal / TLDDP (BC 4.0)</option>
                            <option value="tpb">Antar-TPB (BC 2.7)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Satuan *</label>
                        <select
                            name="unit"
                            x-model="form.unit"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            @forelse ($units as $u)
                                <option value="{{ $u->code }}">
                                    {{ $u->code }} — {{ $u->name }}
                                </option>
                            @empty
                                <option value="KG">KG — Kilogram</option>
                                <option value="M">M — Meter</option>
                                <option value="PCS">PCS — Pieces</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Metode Stok *</label>
                        <select name="valuation_method" x-model="form.valuation_method" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="FIFO">FIFO</option>
                            <option value="FEFO">FEFO</option>
                            <option value="AVG">AVG</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Min Stok *</label>
                        <input type="number" step="0.0001" min="0" name="min_stock" x-model="form.min_stock" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Safety Stok *</label>
                        <input type="number" step="0.0001" min="0" name="safety_stock" x-model="form.safety_stock" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mata Uang *</label>
                        <select
                            name="currency_code"
                            x-model="form.currency_code"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            @forelse ($currencies as $curr)
                                <option value="{{ $curr->code }}">
                                    {{ $curr->code }} ({{ $curr->symbol }}) — {{ $curr->name }}
                                </option>
                            @empty
                                <option value="USD">USD ($) — US Dollar</option>
                                <option value="IDR">IDR (Rp) — Indonesian Rupiah</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Standar Biaya *</label>
                        <input type="number" step="0.0001" min="0" name="standard_cost" x-model="form.standard_cost" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Spesifikasi</label>
                        <input type="text" name="specification" x-model="form.specification" placeholder="Ukuran, warna, grade..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="rm_is_active" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="rm_is_active" class="text-sm text-slate-700">Status Bahan Baku Aktif</label>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                        Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection