@extends('layouts.app')

@section('title', 'Master HS Code & Jenis BC')
@section('page_title', 'Master HS Code & Jenis BC')
@section('page_subtitle', 'Kelola pos tarif HS Code dan jenis dokumen kepabeanan (BC 2.3, 2.5, 2.7, 3.0, 4.0)')

@section('content')
<div
    x-data="{
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.customs-codes.store') }}',
        form: {
            category: 'hs_code',
            code: '',
            name: '',
            direction: 'none',
            tariff_note: '',
            description: '',
            is_active: true,
        },
        handleCategoryChange() {
            if (this.form.category === 'hs_code') {
                this.form.direction = 'none';
            } else if (this.form.direction === 'none') {
                this.form.direction = 'inbound';
            }
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.customs-codes.store') }}';
            this.form = {
                category: 'hs_code',
                code: '',
                name: '',
                direction: 'none',
                tariff_note: '',
                description: '',
                is_active: true,
            };
            this.modalOpen = true;
        },
        openEdit(item, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.form = {
                category: item.category ?? 'hs_code',
                code: item.code ?? '',
                name: item.name ?? '',
                direction: item.category === 'hs_code' ? 'none' : (item.direction ?? 'inbound'),
                tariff_note: item.tariff_note ?? '',
                description: item.description ?? '',
                is_active: Boolean(item.is_active),
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan HS Code & Jenis BC --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Kode Kepabeanan</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Pos Tarif HS Code</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['hs_code'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Jenis Dokumen BC</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['bc_doc'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Kode Aktif</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['active'] }}</div>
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
                <h2 class="text-base font-semibold text-slate-900">Daftar Master HS Code & Jenis BC</h2>
                <p class="text-xs text-slate-500">Menjadi referensi pos tarif barang (RM/SFG/FG) dan jenis dokumen pemasukan/pengeluaran Kawasan Berikat.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.customs-codes.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.customs-codes.export.pdf', request()->query()) }}"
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
                    + Tambah Kode
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.customs-codes.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari kode HS / BC, uraian..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="category" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Kategori</option>
                <option value="hs_code" @selected(($filters['category'] ?? '') === 'hs_code')>HS Code</option>
                <option value="bc_doc" @selected(($filters['category'] ?? '') === 'bc_doc')>Jenis Dokumen BC</option>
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
                <a href="{{ route('master.customs-codes.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Data HS Code & Jenis BC --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Uraian / Nama Dokumen</th>
                        <th class="py-3 px-4">Arus / Ketentuan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($codes as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($item->category === 'hs_code')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        HS Code
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                        Jenis BC
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-xs font-bold text-slate-900 whitespace-nowrap">
                                {{ $item->code }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900">{{ $item->name }}</div>
                                @if ($item->description)
                                    <div class="text-xs text-slate-500">{{ $item->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700">
                                @if ($item->category === 'bc_doc')
                                    <div class="font-semibold text-slate-800">{{ $item->direction_label }}</div>
                                @endif
                                @if ($item->tariff_note)
                                    <div class="text-slate-500">{{ $item->tariff_note }}</div>
                                @elseif ($item->category === 'hs_code')
                                    <span class="text-slate-400">-</span>
                                @endif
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
                                        @click='openEdit(@json($item), "{{ route('master.customs-codes.update', $item) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.customs-codes.destroy', $item) }}"
                                        onsubmit="return confirm('Hapus data {{ $item->code }}?')"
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
                                Belum ada data HS Code / Jenis BC. Klik <strong>+ Tambah Kode</strong> untuk menambah data baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($codes->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $codes->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $codes->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $codes->total() }}</span>
                    data HS Code & Jenis BC
                    (Halaman <span class="font-semibold text-slate-900">{{ $codes->currentPage() }}</span> / {{ $codes->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($codes->hasPages())
                <div>
                    {{ $codes->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit HS Code & Jenis BC --}}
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
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah HS Code / Jenis BC Baru' : 'Edit HS Code / Jenis BC'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                        <select
                            name="category"
                            x-model="form.category"
                            @change="handleCategoryChange()"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            <option value="hs_code">HS Code</option>
                            <option value="bc_doc">Jenis Dokumen BC</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode *</label>
                        <input
                            type="text"
                            name="code"
                            x-model="form.code"
                            required
                            :placeholder="form.category === 'hs_code' ? '6403.99.90' : 'BC 2.3'"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Arus Dokumen *</label>
                        <select
                            name="direction"
                            x-model="form.direction"
                            :disabled="form.category === 'hs_code'"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 disabled:opacity-60 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            <option value="none">Tidak Berlaku (HS Code)</option>
                            <option value="inbound">Pemasukan (Inbound)</option>
                            <option value="outbound">Pengeluaran (Outbound)</option>
                            <option value="both">Masuk & Keluar</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Uraian / Nama Dokumen *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Uraian HS atau nama dokumen BC" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Catatan Tarif / Ketentuan</label>
                        <input type="text" name="tariff_note" x-model="form.tariff_note" placeholder="Penangguhan BM / Fasilitas TPB..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                    <textarea name="description" x-model="form.description" rows="2" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"></textarea>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="cc_is_active" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="cc_is_active" class="text-sm text-slate-700">Status Kode Aktif</label>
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