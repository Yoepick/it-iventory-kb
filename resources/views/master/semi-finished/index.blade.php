@extends('layouts.app')

@section('title', 'Master Barang Setengah Jadi')
@section('page_title', 'Master Barang Setengah Jadi (SFG)')
@section('page_subtitle', 'Kelola item WIP/SFG antar-tahap produksi, HS Code, satuan, mata uang, dan batas stok')

@section('content')
@php
    $defaultUnit = optional($units->first())->code ?? 'PAIR';
    $defaultCurrency = optional($currencies->first())->code ?? 'USD';
@endphp

<div
    x-data="{
        defaultUnit: @js($defaultUnit),
        defaultCurrency: @js($defaultCurrency),
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.semi-finished.store') }}',
        form: {
            sku: '',
            name: '',
            specification: '',
            hs_code: '',
            process_stage: 'stitching',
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
            this.formAction = '{{ route('master.semi-finished.store') }}';
            this.form = {
                sku: '',
                name: '',
                specification: '',
                hs_code: '',
                process_stage: 'stitching',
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
        openEdit(item, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.form = {
                sku: item.sku ?? '',
                name: item.name ?? '',
                specification: item.specification ?? '',
                hs_code: item.hs_code ?? '',
                process_stage: item.process_stage ?? 'stitching',
                unit: item.unit ?? this.defaultUnit,
                valuation_method: item.valuation_method ?? 'FIFO',
                min_stock: item.min_stock ?? 0,
                safety_stock: item.safety_stock ?? 0,
                standard_cost: item.standard_cost ?? 0,
                currency_code: item.currency_code ?? this.defaultCurrency,
                is_active: Boolean(item.is_active),
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan Tahap Proses SFG --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Item SFG</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Tahap Cutting</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['cutting'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Tahap Stitching</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['stitching'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Molding & Sub-Assy</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['molding_assy'] }}</div>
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
                <h2 class="text-base font-semibold text-slate-900">Daftar Master Barang Setengah Jadi (SFG)</h2>
                <p class="text-xs text-slate-500">Digunakan pada BOM bertingkat, mutasi produksi SFG, dan perakitan Barang Jadi (FG).</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.semi-finished.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.semi-finished.export.pdf', request()->query()) }}"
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
                    + Tambah SFG
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.semi-finished.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari SKU, nama, HS Code..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="stage" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Tahap Proses</option>
                <option value="cutting" @selected(($filters['stage'] ?? '') === 'cutting')>Cutting</option>
                <option value="stitching" @selected(($filters['stage'] ?? '') === 'stitching')>Stitching / Sewing</option>
                <option value="molding" @selected(($filters['stage'] ?? '') === 'molding')>Molding / Outsole</option>
                <option value="sub_assy" @selected(($filters['stage'] ?? '') === 'sub_assy')>Sub-Assembly</option>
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
                <a href="{{ route('master.semi-finished.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Data Barang Setengah Jadi --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">SKU</th>
                        <th class="py-3 px-4">Nama Barang Setengah Jadi</th>
                        <th class="py-3 px-4">HS Code</th>
                        <th class="py-3 px-4">Tahap Proses</th>
                        <th class="py-3 px-4">Satuan</th>
                        <th class="py-3 px-4">Min / Safety</th>
                        <th class="py-3 px-4">Standar Biaya</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">
                                {{ $item->sku }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900">{{ $item->name }}</div>
                                @if ($item->specification)
                                    <div class="text-xs text-slate-500">{{ $item->specification }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700 whitespace-nowrap">
                                {{ $item->hs_code ?? '-' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @php
                                    $stageBadge = match ($item->process_stage) {
                                        'cutting' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'stitching' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'molding' => 'bg-cyan-50 text-cyan-800 border-cyan-200',
                                        'sub_assy' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $stageBadge }}">
                                    {{ $item->process_stage_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 whitespace-nowrap">
                                <span class="font-semibold text-slate-900">{{ $item->unit }}</span>
                                <span class="text-slate-400">({{ $item->valuation_method }})</span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 whitespace-nowrap">
                                <div>Min: <span class="font-semibold">{{ rtrim(rtrim(number_format((float) $item->min_stock, 4, '.', ','), '0'), '.') ?: '0' }}</span></div>
                                <div class="text-slate-400">Safety: {{ rtrim(rtrim(number_format((float) $item->safety_stock, 4, '.', ','), '0'), '.') ?: '0' }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs font-semibold text-slate-800 whitespace-nowrap">
                                {{ $item->currency_code }} {{ rtrim(rtrim(number_format((float) $item->standard_cost, 4, '.', ','), '0'), '.') ?: '0' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($item->is_active)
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
                                        @click='openEdit(@json($item), "{{ route('master.semi-finished.update', $item) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.semi-finished.destroy', $item) }}"
                                        onsubmit="return confirm('Hapus data barang setengah jadi {{ $item->name }}?')"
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
                                Belum ada data barang setengah jadi. Klik <strong>+ Tambah SFG</strong> untuk menambah data baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($items->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $items->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $items->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $items->total() }}</span>
                    data barang setengah jadi
                    (Halaman <span class="font-semibold text-slate-900">{{ $items->currentPage() }}</span> / {{ $items->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($items->hasPages())
                <div>
                    {{ $items->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Barang Setengah Jadi --}}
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
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Barang Setengah Jadi Baru' : 'Edit Data Barang Setengah Jadi'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode / SKU SFG *</label>
                        <input type="text" name="sku" x-model="form.sku" required placeholder="SFG-001" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Barang Setengah Jadi *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Nama Item SFG" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">HS Code</label>
                        <input type="text" name="hs_code" x-model="form.hs_code" placeholder="6406.10.00" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tahap Proses *</label>
                        <select name="process_stage" x-model="form.process_stage" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="cutting">Cutting</option>
                            <option value="stitching">Stitching / Sewing</option>
                            <option value="molding">Molding / Outsole</option>
                            <option value="sub_assy">Sub-Assembly</option>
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
                                <option value="PAIR">PAIR — Pasang</option>
                                <option value="PCS">PCS — Pieces</option>
                                <option value="KG">KG — Kilogram</option>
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
                        <input type="text" name="specification" x-model="form.specification" placeholder="Detail proses, ukuran, bahan..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="sfg_is_active" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="sfg_is_active" class="text-sm text-slate-700">Status Barang Setengah Jadi Aktif</label>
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