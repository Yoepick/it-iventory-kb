@extends('layouts.app')

@section('title', 'Master Supplier')
@section('page_title', 'Master Supplier')
@section('page_subtitle', 'Kelola pemasok impor (BC 2.3), lokal TLDDP (BC 4.0), dan antar-TPB (BC 2.7)')

@section('content')
<div
    x-data="{
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.suppliers.store') }}',
        form: {
            code: '',
            name: '',
            supplier_type: 'import',
            npwp_or_tax_id: '',
            country: 'China',
            address: '',
            currency_code: 'USD',
            lead_time_days: 21,
            contact_person: '',
            phone: '',
            email: '',
            is_active: true,
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.suppliers.store') }}';
            this.form = {
                code: '',
                name: '',
                supplier_type: 'import',
                npwp_or_tax_id: '',
                country: 'China',
                address: '',
                currency_code: 'USD',
                lead_time_days: 21,
                contact_person: '',
                phone: '',
                email: '',
                is_active: true,
            };
            this.modalOpen = true;
        },
        openEdit(supplier, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.form = {
                code: supplier.code ?? '',
                name: supplier.name ?? '',
                supplier_type: supplier.supplier_type ?? 'import',
                npwp_or_tax_id: supplier.npwp_or_tax_id ?? '',
                country: supplier.country ?? 'Indonesia',
                address: supplier.address ?? '',
                currency_code: supplier.currency_code ?? 'USD',
                lead_time_days: supplier.lead_time_days ?? 14,
                contact_person: supplier.contact_person ?? '',
                phone: supplier.phone ?? '',
                email: supplier.email ?? '',
                is_active: Boolean(supplier.is_active),
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan Tipe Supplier --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Supplier</div>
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
                <h2 class="text-base font-semibold text-slate-900">Daftar Master Supplier</h2>
                <p class="text-xs text-slate-500">Digunakan untuk pembuatan Purchase Order (PO) dan penerimaan bahan baku (GRN / BC).</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.suppliers.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.suppliers.export.pdf', request()->query()) }}"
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
                    + Tambah Supplier
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.suppliers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari kode, nama, negara, NPWP..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="type" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Tipe Supplier</option>
                <option value="import" @selected(($filters['type'] ?? '') === 'import')>Impor (BC 2.3)</option>
                <option value="local" @selected(($filters['type'] ?? '') === 'local')>Lokal / TLDDP (BC 4.0)</option>
                <option value="tpb" @selected(($filters['type'] ?? '') === 'tpb')>Antar-TPB (BC 2.7)</option>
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
                <a href="{{ route('master.suppliers.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Data Supplier --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Supplier</th>
                        <th class="py-3 px-4">Tipe</th>
                        <th class="py-3 px-4">Negara</th>
                        <th class="py-3 px-4">Kurs</th>
                        <th class="py-3 px-4">Lead Time</th>
                        <th class="py-3 px-4">Kontak</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">
                                {{ $supplier->code }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900">{{ $supplier->name }}</div>
                                @if ($supplier->npwp_or_tax_id)
                                    <div class="text-xs text-slate-500">NPWP/Tax ID: {{ $supplier->npwp_or_tax_id }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @php
                                    $badgeClass = match ($supplier->supplier_type) {
                                        'import' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'local' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'tpb' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badgeClass }}">
                                    {{ $supplier->supplier_type_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-700 whitespace-nowrap">{{ $supplier->country }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800 whitespace-nowrap">{{ $supplier->currency_code }}</td>
                            <td class="py-3 px-4 text-slate-700 whitespace-nowrap">{{ $supplier->lead_time_days }} hari</td>
                            <td class="py-3 px-4 text-xs text-slate-600">
                                <div>{{ $supplier->contact_person ?? '-' }}</div>
                                <div class="text-slate-400">{{ $supplier->phone ?? $supplier->email ?? '' }}</div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($supplier->is_active)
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
                                        @click='openEdit(@json($supplier), "{{ route('master.suppliers.update', $supplier) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.suppliers.destroy', $supplier) }}"
                                        onsubmit="return confirm('Hapus data supplier {{ $supplier->name }}?')"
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
                                Belum ada data supplier. Klik <strong>+ Tambah Supplier</strong> untuk menambah data baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

       <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($suppliers->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $suppliers->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $suppliers->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $suppliers->total() }}</span>
                    data supplier
                    (Halaman <span class="font-semibold text-slate-900">{{ $suppliers->currentPage() }}</span> / {{ $suppliers->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($suppliers->hasPages())
                <div>
                    {{ $suppliers->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Supplier --}}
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
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Supplier Baru' : 'Edit Data Supplier'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Supplier *</label>
                        <input type="text" name="code" x-model="form.code" required placeholder="SUP-001" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Supplier / Vendor *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Nama Pemasok / Pabrik" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tipe Pemasok *</label>
                        <select name="supplier_type" x-model="form.supplier_type" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="import">Impor (BC 2.3)</option>
                            <option value="local">Lokal / TLDDP (BC 4.0)</option>
                            <option value="tpb">Antar-TPB (BC 2.7)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Negara *</label>
                        <input type="text" name="country" x-model="form.country" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mata Uang *</label>
                        <input type="text" name="currency_code" x-model="form.currency_code" required placeholder="USD / IDR" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">NPWP / Tax ID</label>
                        <input type="text" name="npwp_or_tax_id" x-model="form.npwp_or_tax_id" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Lead Time (Hari) *</label>
                        <input type="number" min="0" max="365" name="lead_time_days" x-model="form.lead_time_days" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kontak Person</label>
                        <input type="text" name="contact_person" x-model="form.contact_person" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Telepon</label>
                        <input type="text" name="phone" x-model="form.phone" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="form.email" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Alamat</label>
                    <textarea name="address" x-model="form.address" rows="2" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"></textarea>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="supplier_is_active" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="supplier_is_active" class="text-sm text-slate-700">Status Supplier Aktif</label>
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