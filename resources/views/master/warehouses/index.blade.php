@extends('layouts.app')

@section('title', 'Master Gudang & Zona')
@section('page_title', 'Master Gudang & Zona')
@section('page_subtitle', 'Kelola gudang bahan baku, zona WIP/SFG, gudang barang jadi, non-produksi, dan zona scrap Kawasan Berikat')

@section('content')
@php
    $picCandidates = $picCandidates ?? ($employees ?? collect());
@endphp

<div
    x-data="{
        picCandidates: @js($picCandidates),
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.warehouses.store') }}',
        form: {
            code: '',
            name: '',
            zone_type: 'raw_material',
            location_detail: '',
            capacity_info: '',
            pic_karyawan_id: '',
            pic_name: '',
            description: '',
            is_active: true,
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.warehouses.store') }}';
            this.form = {
                code: '',
                name: '',
                zone_type: 'raw_material',
                location_detail: '',
                capacity_info: '',
                pic_karyawan_id: '',
                pic_name: '',
                description: '',
                is_active: true,
            };
            this.modalOpen = true;
        },
        openEdit(warehouse, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.form = {
                code: warehouse.code ?? '',
                name: warehouse.name ?? '',
                zone_type: warehouse.zone_type ?? 'raw_material',
                location_detail: warehouse.location_detail ?? '',
                capacity_info: warehouse.capacity_info ?? '',
                pic_karyawan_id: warehouse.pic_karyawan_id ? String(warehouse.pic_karyawan_id) : '',
                pic_name: warehouse.pic_name ?? '',
                description: warehouse.description ?? '',
                is_active: Boolean(warehouse.is_active),
            };
            this.modalOpen = true;
        },
        onPicKaryawanChange() {
            if (!this.form.pic_karyawan_id) {
                return;
            }
            const emp = this.picCandidates.find(e => String(e.id) === String(this.form.pic_karyawan_id));
            if (emp && emp.nama) {
                this.form.pic_name = emp.nama;
            }
        },
        get selectedPicDetail() {
            if (!this.form.pic_karyawan_id) return null;
            return this.picCandidates.find(e => String(e.id) === String(this.form.pic_karyawan_id)) || null;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan Gudang & Zona --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Gudang & Zona</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Gudang Bahan Baku</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['raw_material'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">WIP / SFG & Barang Jadi</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['wip_fg'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Zona Scrap & Hold BC</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['scrap_hold'] }}</div>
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
                <h2 class="text-base font-semibold text-slate-900">Daftar Master Gudang & Zona</h2>
                <p class="text-xs text-slate-500">Menentukan lokasi pencatatan stok masuk (GRN), mutasi produksi, barang jadi, non-produksi, dan scrap.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.warehouses.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.warehouses.export.pdf', request()->query()) }}"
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
                    + Tambah Gudang / Zona
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.warehouses.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari kode, nama, lokasi, PIC..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="zone" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Tipe Zona</option>
                <option value="raw_material" @selected(($filters['zone'] ?? '') === 'raw_material')>Gudang Bahan Baku</option>
                <option value="wip_sfg" @selected(($filters['zone'] ?? '') === 'wip_sfg')>Zona WIP / SFG</option>
                <option value="finished_good" @selected(($filters['zone'] ?? '') === 'finished_good')>Gudang Barang Jadi</option>
                <option value="non_production" @selected(($filters['zone'] ?? '') === 'non_production')>Gudang Non-Produksi (Mekanik / IT / GA)</option>
                <option value="scrap" @selected(($filters['zone'] ?? '') === 'scrap')>Zona Scrap / Reject</option>
                <option value="bonded_hold" @selected(($filters['zone'] ?? '') === 'bonded_hold')>Zona Penimbunan / Hold BC</option>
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
                <a href="{{ route('master.warehouses.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Data Gudang & Zona --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Gudang / Zona</th>
                        <th class="py-3 px-4">Tipe Zona</th>
                        <th class="py-3 px-4">Lokasi & Kapasitas</th>
                        <th class="py-3 px-4">PIC (Departemen & Level)</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($warehouses as $warehouse)
                        @php
                            $picEmp = $warehouse->picKaryawan;
                            $picDept = $picEmp?->department;
                            $picPos = $picEmp?->position;
                        @endphp
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-3 px-4 font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">
                                {{ $warehouse->code }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900">{{ $warehouse->name }}</div>
                                @if ($warehouse->description)
                                    <div class="text-xs text-slate-500">{{ $warehouse->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @php
                                    $zoneBadge = match ($warehouse->zone_type) {
                                        'raw_material' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'wip_sfg' => 'bg-cyan-50 text-cyan-800 border-cyan-200',
                                        'finished_good', 'finished_goods' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'non_production' => 'bg-violet-50 text-violet-700 border-violet-200',
                                        'scrap', 'scrap_reject' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'bonded_hold', 'qc_quarantine' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $zoneBadge }}">
                                    {{ $warehouse->zone_type_label ?? $warehouse->zone_type }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700">
                                <div>{{ $warehouse->location_detail ?? '-' }}</div>
                                @if ($warehouse->capacity_info)
                                    <div class="text-slate-400">Kapasitas: {{ $warehouse->capacity_info }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700">
                                <div class="font-semibold text-slate-900">{{ $picEmp?->nama ?? ($warehouse->pic_name ?: '-') }}</div>
                                @if ($picDept || $picPos || $picEmp?->jabatan)
                                    <div class="text-[11px] text-slate-600 mt-0.5">
                                        {{ $picDept?->name ?? 'Tanpa Departemen' }}
                                        @if ($picDept)
                                            <span class="font-mono text-[10px] text-slate-400">({{ $picDept->code }})</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-indigo-700 font-medium mt-0.5">
                                        {{ $picPos?->name ?? ($picEmp?->jabatan ?? '-') }}
                                        @if ($picPos && isset($picPos->level_order))
                                            <span class="px-1.5 py-0.2 rounded bg-indigo-50 border border-indigo-200 text-[10px] font-semibold">
                                                Order {{ $picPos->level_order }}
                                            </span>
                                        @elseif ($picPos && isset($picPos->level))
                                            <span class="px-1.5 py-0.2 rounded bg-indigo-50 border border-indigo-200 text-[10px] font-semibold">
                                                Lv.{{ $picPos->level }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($warehouse->is_active)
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
                                        @click='openEdit(@json($warehouse), "{{ route('master.warehouses.update', $warehouse) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.warehouses.destroy', $warehouse) }}"
                                        onsubmit="return confirm('Hapus data gudang / zona {{ $warehouse->name }}?')"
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
                            <td colspan="7" class="py-10 px-4 text-center text-sm text-slate-500">
                                Belum ada data gudang / zona. Klik <strong>+ Tambah Gudang / Zona</strong> untuk menambah data baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($warehouses->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $warehouses->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $warehouses->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $warehouses->total() }}</span>
                    data gudang & zona
                    (Halaman <span class="font-semibold text-slate-900">{{ $warehouses->currentPage() }}</span> / {{ $warehouses->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($warehouses->hasPages())
                <div>
                    {{ $warehouses->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Gudang & Zona --}}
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
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Gudang / Zona Baru' : 'Edit Data Gudang / Zona'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Gudang / Zona *</label>
                        <input type="text" name="code" x-model="form.code" required placeholder="WH-RM-01" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Gudang / Zona *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Nama Gudang atau Zona" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tipe Zona *</label>
                        <select name="zone_type" x-model="form.zone_type" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="raw_material">Gudang Bahan Baku</option>
                            <option value="wip_sfg">Zona WIP / SFG</option>
                            <option value="finished_good">Gudang Barang Jadi</option>
                            <option value="non_production">Gudang Non-Produksi (Mekanik / IT / GA)</option>
                            <option value="scrap">Zona Scrap / Reject</option>
                            <option value="bonded_hold">Zona Penimbunan / Hold BC</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">PIC / Penanggung Jawab (Departemen & Level)</label>
                        <select
                            name="pic_karyawan_id"
                            x-model="form.pic_karyawan_id"
                            @change="onPicKaryawanChange()"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            <option value="">-- Pilih Karyawan PIC --</option>
                            @foreach ($picCandidates as $emp)
                                @php
                                    $deptLabel = $emp->department?->name ?? 'Tanpa Dept';
                                    $posLabel = $emp->position?->name ?? ($emp->jabatan ?? 'Jabatan');
                                    $lvlLabel = isset($emp->position?->level_order)
                                        ? "Order {$emp->position->level_order}"
                                        : (isset($emp->position?->level) ? "Lv.{$emp->position->level}" : '');
                                @endphp
                                <option value="{{ $emp->id }}">
                                    {{ $emp->nama }} — {{ $deptLabel }} · {{ $posLabel }}{{ $lvlLabel ? " ({$lvlLabel})" : '' }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="pic_name" x-model="form.pic_name">
                        <template x-if="selectedPicDetail">
                            <p class="text-[11px] text-indigo-700 mt-1">
                                Departemen: <strong x-text="selectedPicDetail.department?.name || '-'"></strong> ·
                                Jabatan: <strong x-text="selectedPicDetail.position?.name || selectedPicDetail.jabatan || '-'"></strong>
                            </p>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Lokasi Fisik / Blok</label>
                        <input type="text" name="location_detail" x-model="form.location_detail" placeholder="Gedung A — Blok R1-R10" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kapasitas</label>
                        <input type="text" name="capacity_info" x-model="form.capacity_info" placeholder="1.200 m2 / 500 pallet" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                    <textarea name="description" x-model="form.description" rows="2" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"></textarea>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="wh_is_active" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="wh_is_active" class="text-sm text-slate-700">Status Gudang / Zona Aktif</label>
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