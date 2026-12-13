@extends('layouts.app')

@section('title', 'Master BOM')
@section('page_title', 'Master Bill of Materials (BOM)')
@section('page_subtitle', 'Kelola struktur komponen (RM / SFG) beserta faktor susut/scrap untuk Barang Jadi & SFG')

@section('content')
@php
    $defaultUnit = optional($units->first())->code ?? 'PAIR';
    $firstFgSku = optional($finishedGoods->first())->sku ?? '';
    $firstRmSku = optional($rawMaterials->first())->sku ?? '';
@endphp

<div
    x-data="{
        fgList: @js($finishedGoods),
        sfgList: @js($semiFinishedGoods),
        rmList: @js($rawMaterials),
        defaultUnit: @js($defaultUnit),
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.bom.store') }}',
        form: {
            bom_code: '',
            parent_type: 'finished_good',
            parent_sku: @js($firstFgSku),
            version: 'V1.0',
            output_qty: 1,
            output_unit: @js($defaultUnit),
            effective_date: '',
            notes: '',
            is_active: true,
            items: [],
        },
        parentOptions() {
            return this.form.parent_type === 'semi_finished' ? this.sfgList : this.fgList;
        },
        onParentTypeChange() {
            const opts = this.parentOptions();
            this.form.parent_sku = opts.length ? opts[0].sku : '';
            if (opts.length && opts[0].unit) {
                this.form.output_unit = opts[0].unit;
            }
        },
        onParentSkuChange() {
            const found = this.parentOptions().find(p => p.sku === this.form.parent_sku);
            if (found && found.unit) {
                this.form.output_unit = found.unit;
            }
        },
        componentOptions(type) {
            return type === 'semi_finished' ? this.sfgList : this.rmList;
        },
        addItem() {
            const opts = this.componentOptions('raw_material');
            const first = opts.length ? opts[0] : null;
            this.form.items.push({
                component_type: 'raw_material',
                component_sku: first ? first.sku : '',
                qty_per_unit: 1,
                scrap_factor_pct: 0,
                unit: (first && first.unit) ? first.unit : this.defaultUnit,
                remarks: '',
            });
        },
        removeItem(index) {
            if (this.form.items.length > 1) {
                this.form.items.splice(index, 1);
            }
        },
        onComponentTypeChange(index) {
            const row = this.form.items[index];
            const opts = this.componentOptions(row.component_type);
            const first = opts.length ? opts[0] : null;
            row.component_sku = first ? first.sku : '';
            if (first && first.unit) {
                row.unit = first.unit;
            }
        },
        onComponentSkuChange(index) {
            const row = this.form.items[index];
            const found = this.componentOptions(row.component_type).find(c => c.sku === row.component_sku);
            if (found && found.unit) {
                row.unit = found.unit;
            }
        },
        grossQty(row) {
            const qty = parseFloat(row.qty_per_unit) || 0;
            const scrap = parseFloat(row.scrap_factor_pct) || 0;
            return (qty * (1 + scrap / 100)).toFixed(4);
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.bom.store') }}';
            const firstParent = this.fgList.length ? this.fgList[0] : null;
            const firstComp = this.rmList.length ? this.rmList[0] : null;
            this.form = {
                bom_code: '',
                parent_type: 'finished_good',
                parent_sku: firstParent ? firstParent.sku : '',
                version: 'V1.0',
                output_qty: 1,
                output_unit: (firstParent && firstParent.unit) ? firstParent.unit : this.defaultUnit,
                effective_date: '',
                notes: '',
                is_active: true,
                items: [{
                    component_type: 'raw_material',
                    component_sku: firstComp ? firstComp.sku : '',
                    qty_per_unit: 1,
                    scrap_factor_pct: 0,
                    unit: (firstComp && firstComp.unit) ? firstComp.unit : this.defaultUnit,
                    remarks: '',
                }],
            };
            this.modalOpen = true;
        },
        openEdit(bom, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            const mappedItems = (bom.items && bom.items.length)
                ? bom.items.map(it => ({
                    component_type: it.component_type ?? 'raw_material',
                    component_sku: it.component_sku ?? '',
                    qty_per_unit: it.qty_per_unit ?? 1,
                    scrap_factor_pct: it.scrap_factor_pct ?? 0,
                    unit: it.unit ?? this.defaultUnit,
                    remarks: it.remarks ?? '',
                }))
                : [{
                    component_type: 'raw_material',
                    component_sku: this.rmList.length ? this.rmList[0].sku : '',
                    qty_per_unit: 1,
                    scrap_factor_pct: 0,
                    unit: this.defaultUnit,
                    remarks: '',
                }];

            this.form = {
                bom_code: bom.bom_code ?? '',
                parent_type: bom.parent_type ?? 'finished_good',
                parent_sku: bom.parent_sku ?? '',
                version: bom.version ?? 'V1.0',
                output_qty: bom.output_qty ?? 1,
                output_unit: bom.output_unit ?? this.defaultUnit,
                effective_date: bom.effective_date ? String(bom.effective_date).slice(0, 10) : '',
                notes: bom.notes ?? '',
                is_active: Boolean(bom.is_active),
                items: mappedItems,
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan BOM --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Master BOM</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total_bom'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">BOM Barang Jadi (FG)</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['fg_bom'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">BOM Barang Setengah Jadi (SFG)</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['sfg_bom'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Baris Komponen</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['total_items'] }}</div>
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
                <h2 class="text-base font-semibold text-slate-900">Daftar Master BOM</h2>
                <p class="text-xs text-slate-500">Acuan perhitungan kebutuhan material produksi, mutasi RM/SFG ke FG, dan rekonsiliasi penggunaan bahan Kawasan Berikat.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.bom.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.bom.export.pdf', request()->query()) }}"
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
                    + Tambah BOM
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.bom.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari kode BOM, SKU produk / komponen..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="parent_type" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Produk Induk</option>
                <option value="finished_good" @selected(($filters['parent_type'] ?? '') === 'finished_good')>Barang Jadi (FG)</option>
                <option value="semi_finished" @selected(($filters['parent_type'] ?? '') === 'semi_finished')>Barang Setengah Jadi (SFG)</option>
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
                <a href="{{ route('master.bom.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Data BOM --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode & Versi</th>
                        <th class="py-3 px-4">Produk Induk</th>
                        <th class="py-3 px-4">Output</th>
                        <th class="py-3 px-4">Komponen Penyusun (RM / SFG)</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($boms as $bom)
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-mono text-xs font-bold text-slate-900">{{ $bom->bom_code }}</div>
                                <div class="text-xs text-slate-500">Versi: <span class="font-semibold text-slate-700">{{ $bom->version }}</span></div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $bom->parent_type === 'finished_good' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $bom->parent_type_label }}
                                </span>
                                <div class="font-medium text-slate-900 mt-1">{{ $bom->parent_name }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $bom->parent_sku }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 whitespace-nowrap">
                                <span class="font-semibold text-slate-900">{{ rtrim(rtrim(number_format((float) $bom->output_qty, 4, '.', ','), '0'), '.') ?: '0' }}</span>
                                {{ $bom->output_unit }}
                            </td>
                            <td class="py-3 px-4 text-xs">
                                @if ($bom->items->isEmpty())
                                    <span class="text-slate-400">Belum ada komponen</span>
                                @else
                                    <ul class="space-y-1">
                                        @foreach ($bom->items as $comp)
                                            <li class="flex flex-wrap items-center gap-1.5 text-slate-700">
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[11px] font-semibold text-slate-800">
                                                    {{ $comp->component_type_label }} · {{ $comp->component_sku }}
                                                </span>
                                                <span>{{ $comp->component_name }}</span>
                                                <span class="font-semibold text-slate-900">
                                                    — {{ rtrim(rtrim(number_format((float) $comp->qty_per_unit, 6, '.', ','), '0'), '.') ?: '0' }} {{ $comp->unit }}
                                                </span>
                                                @if ((float) $comp->scrap_factor_pct > 0)
                                                    <span class="text-amber-700">(Scrap {{ rtrim(rtrim(number_format((float) $comp->scrap_factor_pct, 2, '.', ','), '0'), '.') }}%)</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($bom->is_active)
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
                                        @click='openEdit(@json($bom), "{{ route('master.bom.update', $bom) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.bom.destroy', $bom) }}"
                                        onsubmit="return confirm('Hapus BOM {{ $bom->bom_code }}?')"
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
                            <td colspan="6" class="py-10 px-4 text-center text-sm text-slate-500">
                                Belum ada data Master BOM. Klik <strong>+ Tambah BOM</strong> untuk membuat struktur BOM baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($boms->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $boms->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $boms->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $boms->total() }}</span>
                    data Master BOM
                    (Halaman <span class="font-semibold text-slate-900">{{ $boms->currentPage() }}</span> / {{ $boms->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($boms->hasPages())
                <div>
                    {{ $boms->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit BOM --}}
    <div
        x-show="modalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div
            @click.outside="modalOpen = false"
            class="bg-white rounded-2xl border border-slate-200 w-full max-w-4xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col"
        >
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Master BOM Baru' : 'Edit Master BOM'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-5 overflow-y-auto">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- Header BOM --}}
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode BOM *</label>
                        <input type="text" name="bom_code" x-model="form.bom_code" required placeholder="BOM-FG001-V1" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tipe Produk Induk *</label>
                        <select name="parent_type" x-model="form.parent_type" @change="onParentTypeChange()" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="finished_good">Barang Jadi (FG)</option>
                            <option value="semi_finished">Barang Setengah Jadi (SFG)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Produk Induk (SKU & Nama) *</label>
                        <select name="parent_sku" x-model="form.parent_sku" @change="onParentSkuChange()" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <template x-for="p in parentOptions()" :key="p.sku">
                                <option :value="p.sku" x-text="p.sku + ' — ' + p.name"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Versi BOM *</label>
                        <input type="text" name="version" x-model="form.version" required placeholder="V1.0" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Output Qty *</label>
                        <input type="number" step="0.0001" min="0.0001" name="output_qty" x-model="form.output_qty" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Satuan Output *</label>
                        <select name="output_unit" x-model="form.output_unit" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            @forelse ($units as $u)
                                <option value="{{ $u->code }}">{{ $u->code }} — {{ $u->name }}</option>
                            @empty
                                <option value="PAIR">PAIR — Pasang</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Efektif</label>
                        <input type="date" name="effective_date" x-model="form.effective_date" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                {{-- Daftar Komponen BOM --}}
                <div class="space-y-3 pt-2 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Komponen Penyusun BOM</h4>
                            <p class="text-[11px] text-slate-400">Qty Kotor = Qty Bersih × (1 + Scrap % / 100)</p>
                        </div>
                        <button
                            type="button"
                            @click="addItem()"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 cursor-pointer"
                        >
                            + Tambah Komponen
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(row, idx) in form.items" :key="idx">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 p-3 rounded-xl border border-slate-200/90 bg-slate-50/40 items-end">
                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Tipe</label>
                                    <select
                                        :name="`items[${idx}][component_type]`"
                                        x-model="row.component_type"
                                        @change="onComponentTypeChange(idx)"
                                        required
                                        class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                    >
                                        <option value="raw_material">RM (Bahan Baku)</option>
                                        <option value="semi_finished">SFG (Setengah Jadi)</option>
                                    </select>
                                </div>

                                <div class="md:col-span-4">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Komponen</label>
                                    <select
                                        :name="`items[${idx}][component_sku]`"
                                        x-model="row.component_sku"
                                        @change="onComponentSkuChange(idx)"
                                        required
                                        class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                    >
                                        <template x-for="c in componentOptions(row.component_type)" :key="c.sku">
                                            <option :value="c.sku" x-text="c.sku + ' — ' + c.name"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Qty Bersih</label>
                                    <input
                                        type="number"
                                        step="0.000001"
                                        min="0.000001"
                                        :name="`items[${idx}][qty_per_unit]`"
                                        x-model="row.qty_per_unit"
                                        required
                                        class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                    >
                                </div>

                                <div class="md:col-span-1">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Scrap %</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        :name="`items[${idx}][scrap_factor_pct]`"
                                        x-model="row.scrap_factor_pct"
                                        class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                    >
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Satuan</label>
                                    <select
                                        :name="`items[${idx}][unit]`"
                                        x-model="row.unit"
                                        required
                                        class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                    >
                                        @forelse ($units as $u)
                                            <option value="{{ $u->code }}">{{ $u->code }}</option>
                                        @empty
                                            <option value="PAIR">PAIR</option>
                                        @endforelse
                                    </select>
                                </div>

                                <div class="md:col-span-1 flex justify-end">
                                    <button
                                        type="button"
                                        @click="removeItem(idx)"
                                        :disabled="form.items.length === 1"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 disabled:opacity-30 cursor-pointer"
                                        title="Hapus baris komponen"
                                    >
                                        ✕
                                    </button>
                                </div>

                                <div class="md:col-span-12 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 pt-1">
                                    <span>Estimasi Qty Kotor: <strong class="text-slate-800" x-text="grossQty(row)"></strong> <span x-text="row.unit"></span></span>
                                    <input
                                        type="text"
                                        :name="`items[${idx}][remarks]`"
                                        x-model="row.remarks"
                                        placeholder="Catatan komponen (opsional)..."
                                        class="flex-1 min-w-[200px] rounded-lg border border-slate-300/80 bg-white px-2.5 py-1 text-xs text-slate-700"
                                    >
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Catatan BOM</label>
                    <input type="text" name="notes" x-model="form.notes" placeholder="Catatan revisi atau standar proses..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="bom_is_active" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="bom_is_active" class="text-sm text-slate-700">Status BOM Aktif</label>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                        Simpan BOM
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection