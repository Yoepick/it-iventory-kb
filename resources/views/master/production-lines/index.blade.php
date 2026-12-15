@extends('layouts.app')

@section('title', 'Master Lini & Area Produksi')
@section('page_title', 'Master Lini & Area Produksi')
@section('page_subtitle', 'Kelola daftar lini, area kerja, jenis proses (Sablon, Jahit, Assembling, Finishing), dan kapasitas harian untuk SPK')

@section('content')
@php
    $perms = $permissions ?? ['view' => true, 'create' => true, 'update' => true, 'delete' => true];
@endphp

<div
    x-data="{
        modalOpen: false,
        mode: 'create',
        formAction: '{{ route('master.production-lines.store') }}',
        form: {
            code: '',
            name: '',
            process_type: '',
            department_id: '',
            warehouse_id: '',
            daily_capacity: '',
            capacity_unit: 'PCS',
            is_active: true,
            notes: '',
        },
        openCreate() {
            this.mode = 'create';
            this.formAction = '{{ route('master.production-lines.store') }}';
            this.form = {
                code: '',
                name: '',
                process_type: '',
                department_id: '',
                warehouse_id: '',
                daily_capacity: '',
                capacity_unit: 'PCS',
                is_active: true,
                notes: '',
            };
            this.modalOpen = true;
        },
        openEdit(row, url) {
            this.mode = 'edit';
            this.formAction = url;
            this.form = {
                code: row.code || '',
                name: row.name || '',
                process_type: row.process_type || '',
                department_id: row.department_id ? String(row.department_id) : '',
                warehouse_id: row.warehouse_id ? String(row.warehouse_id) : '',
                daily_capacity: row.daily_capacity ?? '',
                capacity_unit: row.capacity_unit || 'PCS',
                is_active: Boolean(row.is_active),
                notes: row.notes || '',
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="space-y-6"
>
    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Lini / Area Produksi</h2>
                <p class="text-xs text-slate-500">Lini yang berstatus <strong>Aktif</strong> akan otomatis muncul sebagai pilihan Combo Box saat pembuatan Work Order (SPK).</p>
            </div>
            @if (!empty($perms['create']))
                <button type="button" @click="openCreate()" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 cursor-pointer">
                    + Tambah Lini Produksi
                </button>
            @endif
        </div>

        <form method="GET" action="{{ route('master.production-lines.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-3 border-t border-slate-200/70">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode, nama lini, atau proses..." class="sm:col-span-2 rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
            <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="1" @selected(($filters['status'] ?? '') === '1')>Aktif</option>
                <option value="0" @selected(($filters['status'] ?? '') === '0')>Nonaktif</option>
            </select>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 cursor-pointer">Filter</button>
                <a href="{{ route('master.production-lines.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode Lini</th>
                        <th class="py-3 px-4">Nama Lini / Area</th>
                        <th class="py-3 px-4">Jenis Proses</th>
                        <th class="py-3 px-4">Departemen / Gudang</th>
                        <th class="py-3 px-4 text-right">Kapasitas / Hari</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($lines as $line)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono font-bold text-indigo-700">{{ $line->code }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900">{{ $line->name }}</div>
                                @if ($line->notes)
                                    <div class="text-[11px] text-slate-500">{{ $line->notes }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                @if ($line->process_type)
                                    <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 font-medium">{{ $line->process_type }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                <div>{{ $line->department?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $line->warehouse ? "{$line->warehouse->code} — {$line->warehouse->name}" : '' }}</div>
                            </td>
                            <td class="py-3 px-4 text-right font-mono">
                                {{ $line->daily_capacity ? number_format((float) $line->daily_capacity, 0) . ' ' . ($line->capacity_unit ?? '') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($line->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if (!empty($perms['update']))
                                        <button type="button" @click='openEdit(@json($line), "{{ route('master.production-lines.update', $line) }}")' class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 cursor-pointer">
                                            Edit
                                        </button>
                                    @endif
                                    @if (!empty($perms['delete']))
                                        <form method="POST" action="{{ route('master.production-lines.destroy', $line) }}" onsubmit="return confirm('Hapus lini {{ $line->code }}?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center text-slate-500">Belum ada data Master Lini Produksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($lines->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">{{ $lines->links() }}</div>
        @endif
    </div>

    {{-- Modal Form --}}
    <div x-show="modalOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="modalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900" x-text="mode === 'create' ? 'Tambah Lini / Area Produksi' : 'Edit Lini / Area Produksi'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Lini *</label>
                        <input type="text" name="code" x-model="form.code" required placeholder="LINE-SEW-01" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Jenis Proses</label>
                        <input type="text" name="process_type" x-model="form.process_type" list="processTypeSuggestions" placeholder="Sablon / Menjahit / Assembling" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                        <datalist id="processTypeSuggestions">
                            <option value="Cutting"></option>
                            <option value="Sablon"></option>
                            <option value="Menjahit"></option>
                            <option value="Assembling"></option>
                            <option value="Finishing"></option>
                            <option value="Packing"></option>
                        </datalist>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lini / Area Produksi *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Line Jahit A / Area Sablon 1" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Departemen</label>
                        <select name="department_id" x-model="form.department_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            <option value="">-- Pilih Departemen --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Gudang Produksi Default</label>
                        <select name="warehouse_id" x-model="form.warehouse_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->code }} — {{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kapasitas Harian</label>
                        <input type="number" step="any" min="0" name="daily_capacity" x-model="form.daily_capacity" placeholder="1200" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Satuan Kapasitas</label>
                        <input type="text" name="capacity_unit" x-model="form.capacity_unit" placeholder="PCS / PAIR" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm uppercase">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                        <textarea name="notes" x-model="form.notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600">
                    <span>Aktif (Tampilkan pada Combo Box SPK)</span>
                </label>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm text-slate-700">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection