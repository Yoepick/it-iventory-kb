@extends('layouts.app')

@section('title', 'Master Satuan & Mata Uang')
@section('page_title', 'Master Satuan & Mata Uang')
@section('page_subtitle', 'Kelola satuan barang (KG, M, PCS, PAIR) dan mata uang beserta kurs acuan IDR')

@section('content')
<div
    x-data="{
        activeTab: @js($activeTab),
        unitModalOpen: false,
        unitModalMode: 'create',
        unitFormAction: '{{ route('master.units-currencies.units.store') }}',
        unitForm: {
            code: '',
            name: '',
            factor_to_base: 1,
            is_active: true,
        },
        openCreateUnit() {
            this.unitModalMode = 'create';
            this.unitFormAction = '{{ route('master.units-currencies.units.store') }}';
            this.unitForm = { code: '', name: '', factor_to_base: 1, is_active: true };
            this.unitModalOpen = true;
        },
        openEditUnit(unit, url) {
            this.unitModalMode = 'edit';
            this.unitFormAction = url;
            this.unitForm = {
                code: unit.code ?? '',
                name: unit.name ?? '',
                factor_to_base: unit.factor_to_base ?? 1,
                is_active: Boolean(unit.is_active),
            };
            this.unitModalOpen = true;
        },

        currencyModalOpen: false,
        currencyModalMode: 'create',
        currencyFormAction: '{{ route('master.units-currencies.currencies.store') }}',
        currencyForm: {
            code: '',
            name: '',
            symbol: '',
            exchange_rate_to_idr: 1,
            is_base: false,
            is_active: true,
        },
        openCreateCurrency() {
            this.currencyModalMode = 'create';
            this.currencyFormAction = '{{ route('master.units-currencies.currencies.store') }}';
            this.currencyForm = { code: '', name: '', symbol: '', exchange_rate_to_idr: 1, is_base: false, is_active: true };
            this.currencyModalOpen = true;
        },
        openEditCurrency(currency, url) {
            this.currencyModalMode = 'edit';
            this.currencyFormAction = url;
            this.currencyForm = {
                code: currency.code ?? '',
                name: currency.name ?? '',
                symbol: currency.symbol ?? '',
                exchange_rate_to_idr: currency.exchange_rate_to_idr ?? 1,
                is_base: Boolean(currency.is_base),
                is_active: Boolean(currency.is_active),
            };
            this.currencyModalOpen = true;
        }
    }"
    @keydown.escape.window="unitModalOpen = false; currencyModalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Satuan</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total_units'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Satuan Aktif</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['active_units'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Mata Uang</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['total_currencies'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Base Currency</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['base_currency'] }}</div>
        </div>
    </div>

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

    {{-- Filter & Switch Tab --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200/80">
                <button
                    type="button"
                    @click="activeTab = 'units'"
                    :class="activeTab === 'units' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
                    class="px-4 py-1.5 rounded-lg text-xs transition cursor-pointer"
                >
                    Master Satuan (Units)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'currencies'"
                    :class="activeTab === 'currencies' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
                    class="px-4 py-1.5 rounded-lg text-xs transition cursor-pointer"
                >
                    Master Mata Uang (Currencies)
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2" x-show="activeTab === 'units'">
                <a href="{{ route('master.units-currencies.units.export.excel', request()->query()) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition">
                    Export Excel Satuan
                </a>
                <a href="{{ route('master.units-currencies.units.export.pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 transition">
                    Preview PDF Satuan
                </a>
                <button type="button" @click="openCreateUnit()" class="px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer">
                    + Tambah Satuan
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2" x-show="activeTab === 'currencies'" x-cloak>
                <a href="{{ route('master.units-currencies.currencies.export.excel', request()->query()) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition">
                    Export Excel Kurs
                </a>
                <a href="{{ route('master.units-currencies.currencies.export.pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 transition">
                    Preview PDF Kurs
                </a>
                <button type="button" @click="openCreateCurrency()" class="px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer">
                    + Tambah Mata Uang
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.units-currencies.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t border-slate-200/70">
            <input type="hidden" name="tab" :value="activeTab">

            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari kode, nama, simbol..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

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
                @foreach ($allowedPerPage as $size)
                    <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 10) === $size)>
                        Tampil {{ $size }} / hal
                    </option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 transition cursor-pointer">
                    Filter
                </button>
                <a href="{{ route('master.units-currencies.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tab Satuan --}}
    <div x-show="activeTab === 'units'" class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Satuan</th>
                        <th class="py-3 px-4">Faktor Konversi</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($units as $unit)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono text-xs font-bold text-slate-900">{{ $unit->code }}</td>
                            <td class="py-3 px-4 font-medium text-slate-900">{{ $unit->name }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700">{{ rtrim(rtrim(number_format((float) $unit->factor_to_base, 6, '.', ','), '0'), '.') ?: '1' }}</td>
                            <td class="py-3 px-4">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $unit->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <button type="button" @click='openEditUnit(@json($unit), "{{ route('master.units-currencies.units.update', $unit) }}")' class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('master.units-currencies.units.destroy', $unit) }}" onsubmit="return confirm('Hapus satuan {{ $unit->code }}?')" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada data satuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($units->total() > 0)
                    Menampilkan <span class="font-semibold text-slate-900">{{ $units->firstItem() }}</span>–<span class="font-semibold text-slate-900">{{ $units->lastItem() }}</span> dari <span class="font-semibold text-slate-900">{{ $units->total() }}</span> satuan
                @else
                    Tidak ada data satuan
                @endif
            </div>
            @if ($units->hasPages()) <div>{{ $units->links() }}</div> @endif
        </div>
    </div>

    {{-- Tab Mata Uang --}}
    <div x-show="activeTab === 'currencies'" x-cloak class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Mata Uang</th>
                        <th class="py-3 px-4">Simbol</th>
                        <th class="py-3 px-4">Kurs ke IDR</th>
                        <th class="py-3 px-4">Base</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($currencies as $currency)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono text-xs font-bold text-slate-900">{{ $currency->code }}</td>
                            <td class="py-3 px-4 font-medium text-slate-900">{{ $currency->name }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ $currency->symbol }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-700">Rp {{ number_format((float) $currency->exchange_rate_to_idr, 4, '.', ',') }}</td>
                            <td class="py-3 px-4">
                                @if ($currency->is_base)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">Base</span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $currency->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $currency->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <button type="button" @click='openEditCurrency(@json($currency), "{{ route('master.units-currencies.currencies.update', $currency) }}")' class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer">Edit</button>
                                @if (! $currency->is_base)
                                    <form method="POST" action="{{ route('master.units-currencies.currencies.destroy', $currency) }}" onsubmit="return confirm('Hapus mata uang {{ $currency->code }}?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada data mata uang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($currencies->total() > 0)
                    Menampilkan <span class="font-semibold text-slate-900">{{ $currencies->firstItem() }}</span>–<span class="font-semibold text-slate-900">{{ $currencies->lastItem() }}</span> dari <span class="font-semibold text-slate-900">{{ $currencies->total() }}</span> mata uang
                @else
                    Tidak ada data mata uang
                @endif
            </div>
            @if ($currencies->hasPages()) <div>{{ $currencies->links() }}</div> @endif
        </div>
    </div>

    {{-- Modal Satuan --}}
    <div x-show="unitModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="unitModalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-lg shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900" x-text="unitModalMode === 'create' ? 'Tambah Satuan Baru' : 'Edit Data Satuan'"></h3>
                <button type="button" @click="unitModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form :action="unitFormAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="unitModalMode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Satuan *</label>
                        <input type="text" name="code" x-model="unitForm.code" required placeholder="KG / M / PCS" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Faktor Konversi *</label>
                        <input type="number" step="0.000001" min="0.000001" name="factor_to_base" x-model="unitForm.factor_to_base" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Satuan *</label>
                    <input type="text" name="name" x-model="unitForm.name" required placeholder="Kilogram" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="unitForm.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Status Satuan Aktif</span>
                </label>
                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="unitModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Mata Uang --}}
    <div x-show="currencyModalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="currencyModalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-lg shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900" x-text="currencyModalMode === 'create' ? 'Tambah Mata Uang Baru' : 'Edit Data Mata Uang'"></h3>
                <button type="button" @click="currencyModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form :action="currencyFormAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="currencyModalMode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode *</label>
                        <input type="text" name="code" x-model="currencyForm.code" required placeholder="USD" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Simbol *</label>
                        <input type="text" name="symbol" x-model="currencyForm.symbol" required placeholder="$ / Rp" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kurs ke IDR *</label>
                        <input type="number" step="0.0001" min="0.0001" name="exchange_rate_to_idr" x-model="currencyForm.exchange_rate_to_idr" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Mata Uang *</label>
                    <input type="text" name="name" x-model="currencyForm.name" required placeholder="US Dollar" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                </div>
                <div class="flex flex-wrap items-center gap-6 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_base" value="1" x-model="currencyForm.is_base" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Base Currency</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="currencyForm.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Status Aktif</span>
                    </label>
                </div>
                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="currencyModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection