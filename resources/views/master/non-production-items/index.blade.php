@extends('layouts.app')

@section('title', 'Master Barang Non-Produksi')
@section('page_title', 'Master Barang Non-Produksi')
@section('page_subtitle', 'Kelola master barang kebutuhan non-produksi seperti stop kontak, alat kelistrikan, lampu, tools, dan perlengkapan umum')

@section('content')
<div
    x-data="{
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.non-production-items.store') }}',
        form: {
            sku: '',
            name: '',
            category: 'Kelistrikan',
            specification: '',
            brand: '',
            unit: 'PCS',
            warehouse_id: '',
            min_stock: '0',
            unit_price: '0',
            currency: 'IDR',
            notes: '',
            is_active: true,
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.non-production-items.store') }}';
            this.form = {
                sku: '',
                name: '',
                category: 'Kelistrikan',
                specification: '',
                brand: '',
                unit: 'PCS',
                warehouse_id: '',
                min_stock: '0',
                unit_price: '0',
                currency: 'IDR',
                notes: '',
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
                category: item.category ?? 'Kelistrikan',
                specification: item.specification ?? '',
                brand: item.brand ?? '',
                unit: item.unit ?? 'PCS',
                warehouse_id: item.warehouse_id ? String(item.warehouse_id) : '',
                min_stock: item.min_stock ?? '0',
                unit_price: item.unit_price ?? '0',
                currency: item.currency ?? 'IDR',
                notes: item.notes ?? '',
                is_active: Boolean(item.is_active),
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Master Barang Non-Produksi</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total_items'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Item Aktif</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['active_items'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Kelistrikan & Penerangan</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['electrical_items'] }}</div>
        </div>
    </div>

    {{-- Error Validasi --}}
    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
            <div class="font-semibold mb-1">Periksa kembali data barang non-produksi:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filter & Tombol Tambah --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Barang Non-Produksi</h2>
                <p class="text-xs text-slate-500">Terpisah dari master Bahan Baku (RM), SFG, dan Barang Jadi (FG) untuk kebutuhan operasional & fasilitas.</p>
            </div>

            <button
                type="button"
                @click="openCreate()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer"
            >
                + Tambah Barang Non-Produksi
            </button>
        </div>

        <form method="GET" action="{{ route('master.non-production-items.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                placeholder="Cari SKU, nama barang, spesifikasi, merek..."
                class="lg:col-span-2 rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="category" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($filters['category'] === $cat)>{{ $cat }}</option>
                @endforeach
            </select>

            <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Status</option>
                <option value="1" @selected($filters['status'] === '1')>Aktif</option>
                <option value="0" @selected($filters['status'] === '0')>Nonaktif</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 transition cursor-pointer">
                    Filter
                </button>
                <a href="{{ route('master.non-production-items.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Barang Non-Produksi --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">SKU & Nama Barang</th>
                        <th class="py-3 px-4">Kategori & Spesifikasi</th>
                        <th class="py-3 px-4">Satuan & Min. Stok</th>
                        <th class="py-3 px-4 text-right">Harga Referensi</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-3 px-4">
                                <div class="font-mono text-xs font-bold text-indigo-700">{{ $item->sku }}</div>
                                <div class="font-semibold text-slate-900">{{ $item->name }}</div>
                                @if ($item->brand)
                                    <div class="text-xs text-slate-500">Merek: {{ $item->brand }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs">
                                <span class="inline-flex px-2 py-0.5 rounded-md font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $item->category }}
                                </span>
                                @if ($item->specification)
                                    <div class="text-slate-600 mt-1">{{ $item->specification }}</div>
                                @endif
                                @if ($item->warehouse)
                                    <div class="text-[11px] text-slate-400 mt-0.5">Lokasi: {{ $item->warehouse->code }} — {{ $item->warehouse->name }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs whitespace-nowrap">
                                <div class="font-semibold text-slate-800">Satuan: {{ $item->unit }}</div>
                                <div class="text-slate-500 mt-0.5">Min. Stok: {{ rtrim(rtrim(number_format((float) $item->min_stock, 4, '.', ','), '0'), '.') ?: '0' }}</div>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs whitespace-nowrap">
                                {{ $item->currency }} {{ number_format((float) $item->unit_price, 2, '.', ',') }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if ($item->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click='openEdit(@json($item), "{{ route('master.non-production-items.update', $item) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    >
                                        Ubah
                                    </button>
                                    <form
                                        method="POST"
                                        action="{{ route('master.non-production-items.destroy', $item) }}"
                                        onsubmit="return confirm('Hapus barang non-produksi {{ $item->sku }}?')"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-sm text-slate-500">
                                Belum ada data barang non-produksi. Klik <strong>+ Tambah Barang Non-Produksi</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Tambah / Edit Barang Non-Produksi --}}
    <div
        x-show="modalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.outside="modalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Barang Non-Produksi' : 'Edit Barang Non-Produksi'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode SKU *</label>
                        <input type="text" name="sku" x-model="form.sku" required placeholder="NP-ELC-0005" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono uppercase">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Barang *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Contoh: Stop Kontak Arde 16A / Lampu LED 18W" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                        <select name="category" x-model="form.category" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Merek</label>
                        <input type="text" name="brand" x-model="form.brand" placeholder="Philips, Schneider, Broco..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Satuan *</label>
                        <input type="text" name="unit" x-model="form.unit" required list="np-units-list" placeholder="PCS, ROLL, UNIT" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono uppercase">
                        <datalist id="np-units-list">
                            @foreach ($units as $u)
                                <option value="{{ $u->code }}">{{ $u->name }}</option>
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Spesifikasi Teknis</label>
                        <input type="text" name="specification" x-model="form.specification" placeholder="Contoh: 16A 250V~ / 18W 6500K" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Gudang / Lokasi Penyimpanan</label>
                        <select name="warehouse_id" x-model="form.warehouse_id" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                            <option value="">-- Opsional --</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->code }} — {{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Minimum Stok</label>
                        <input type="number" step="0.0001" min="0" name="min_stock" x-model="form.min_stock" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Harga Satuan Referensi</label>
                        <input type="number" step="0.01" min="0" name="unit_price" x-model="form.unit_price" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mata Uang</label>
                        <select name="currency" x-model="form.currency" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                            @foreach ($currencies as $curr)
                                <option value="{{ $curr->code }}">{{ $curr->code }}</option>
                            @endforeach
                            @if ($currencies->isEmpty())
                                <option value="IDR">IDR</option>
                                <option value="USD">USD</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Catatan</label>
                    <input type="text" name="notes" x-model="form.notes" placeholder="Keterangan penggunaan barang non-produksi" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600">
                        <span>Status Aktif</span>
                    </label>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 cursor-pointer">
                            Simpan Barang
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection