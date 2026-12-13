@extends('layouts.app')

@section('title', 'Master Departemen & Jabatan')
@section('page_title', 'Master Departemen & Jabatan')
@section('page_subtitle', 'Kelola struktur departemen dan daftar jabatan di dalam setiap departemen')

@section('content')
<div
    x-data="{
        deptModalOpen: false,
        deptModalMode: 'create',
        deptFormAction: '{{ route('master.departments.store') }}',
        deptForm: {
            code: '',
            name: '',
            description: '',
            is_active: true,
        },
        posModalOpen: false,
        posModalMode: 'create',
        posDeptName: '',
        posFormAction: '',
        posForm: {
            code: '',
            name: '',
            level_order: 1,
            description: '',
            is_active: true,
        },
        openCreateDept() {
            this.deptModalMode = 'create';
            this.deptFormAction = '{{ route('master.departments.store') }}';
            this.deptForm = {
                code: '',
                name: '',
                description: '',
                is_active: true,
            };
            this.deptModalOpen = true;
        },
        openEditDept(dept, updateUrl) {
            this.deptModalMode = 'edit';
            this.deptFormAction = updateUrl;
            this.deptForm = {
                code: dept.code ?? '',
                name: dept.name ?? '',
                description: dept.description ?? '',
                is_active: Boolean(dept.is_active),
            };
            this.deptModalOpen = true;
        },
        openCreatePos(deptName, storePosUrl) {
            this.posModalMode = 'create';
            this.posDeptName = deptName;
            this.posFormAction = storePosUrl;
            this.posForm = {
                code: '',
                name: '',
                level_order: 1,
                description: '',
                is_active: true,
            };
            this.posModalOpen = true;
        },
        openEditPos(deptName, pos, updatePosUrl) {
            this.posModalMode = 'edit';
            this.posDeptName = deptName;
            this.posFormAction = updatePosUrl;
            this.posForm = {
                code: pos.code ?? '',
                name: pos.name ?? '',
                level_order: pos.level_order ?? 1,
                description: pos.description ?? '',
                is_active: Boolean(pos.is_active),
            };
            this.posModalOpen = true;
        }
    }"
    @keydown.escape.window="deptModalOpen = false; posModalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan Departemen & Jabatan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Departemen</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total_dept'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Departemen Aktif</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['active_dept'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Jabatan</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['total_pos'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Jabatan Aktif</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['active_pos'] }}</div>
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
                <h2 class="text-base font-semibold text-slate-900">Daftar Departemen & Jabatan</h2>
                <p class="text-xs text-slate-500">Kelola departemen beserta jabatan di dalamnya untuk referensi data karyawan dan struktur organisasi.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.departments.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.departments.export.pdf', request()->query()) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 transition"
                >
                    Preview PDF
                </a>
                <button
                    type="button"
                    @click="openCreateDept()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer"
                >
                    + Tambah Departemen
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.departments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari departemen atau nama jabatan..."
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
                <a href="{{ route('master.departments.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Departemen beserta Jabatan di Dalamnya --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Departemen</th>
                        <th class="py-3 px-4">Daftar Jabatan di Departemen</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi Departemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($departments as $dept)
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-3.5 px-4 font-mono text-xs font-bold text-slate-900 whitespace-nowrap">
                                {{ $dept->code }}
                            </td>
                            <td class="py-3.5 px-4 min-w-[200px]">
                                <div class="font-semibold text-slate-900">{{ $dept->name }}</div>
                                @if ($dept->description)
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $dept->description }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-xs font-medium text-slate-500">
                                        {{ $dept->positions->count() }} Jabatan
                                    </span>
                                    <button
                                        type="button"
                                        @click='openCreatePos(@json($dept->name), "{{ route('master.departments.positions.store', $dept) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition cursor-pointer"
                                    >
                                        + Jabatan
                                    </button>
                                </div>

                                @if ($dept->positions->isEmpty())
                                    <div class="text-xs text-slate-400 italic py-1">Belum ada jabatan pada departemen ini.</div>
                                @else
                                    <div class="space-y-1.5">
                                        @foreach ($dept->positions as $pos)
                                            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 rounded-xl border border-slate-200/80 bg-slate-50/50 text-xs">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-mono text-[11px] font-semibold text-slate-600">{{ $pos->code }}</span>
                                                    <span class="font-semibold text-slate-900">{{ $pos->name }}</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] text-slate-500">
                                                        Lv.{{ $pos->level_order }}
                                                    </span>
                                                    @if (! $pos->is_active)
                                                        <span class="px-1.5 py-0.5 rounded bg-slate-200/70 text-[10px] text-slate-600">Nonaktif</span>
                                                    @endif
                                                </div>

                                                <div class="inline-flex items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click='openEditPos(@json($dept->name), @json($pos), "{{ route('master.departments.positions.update', [$dept, $pos]) }}")'
                                                        class="px-2 py-0.5 rounded text-[11px] font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                                    >
                                                        Edit
                                                    </button>

                                                    <form
                                                        method="POST"
                                                        action="{{ route('master.departments.positions.destroy', [$dept, $pos]) }}"
                                                        onsubmit="return confirm('Hapus jabatan {{ $pos->name }}?')"
                                                        class="inline"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            class="px-2 py-0.5 rounded text-[11px] font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if ($dept->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click='openEditDept(@json($dept), "{{ route('master.departments.update', $dept) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.departments.destroy', $dept) }}"
                                        onsubmit="return confirm('Hapus departemen {{ $dept->name }} beserta seluruh jabatan di dalamnya?')"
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
                            <td colspan="5" class="py-10 px-4 text-center text-sm text-slate-500">
                                Belum ada data departemen. Klik <strong>+ Tambah Departemen</strong> untuk menambah data baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($departments->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $departments->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $departments->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $departments->total() }}</span>
                    departemen
                    (Halaman <span class="font-semibold text-slate-900">{{ $departments->currentPage() }}</span> / {{ $departments->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($departments->hasPages())
                <div>
                    {{ $departments->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Departemen --}}
    <div
        x-show="deptModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div
            @click.outside="deptModalOpen = false"
            class="bg-white rounded-2xl border border-slate-200 w-full max-w-lg shadow-xl overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900" x-text="deptModalMode === 'create' ? 'Tambah Departemen Baru' : 'Edit Departemen'"></h3>
                <button type="button" @click="deptModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="deptFormAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="deptModalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Dept *</label>
                        <input type="text" name="code" x-model="deptForm.code" required placeholder="DEPT-IT" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Departemen *</label>
                        <input type="text" name="name" x-model="deptForm.name" required placeholder="Nama Departemen" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan</label>
                    <input type="text" name="description" x-model="deptForm.description" placeholder="Tugas pokok departemen..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="dept_is_active" name="is_active" value="1" x-model="deptForm.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="dept_is_active" class="text-sm text-slate-700">Status Departemen Aktif</label>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="deptModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                        Simpan Departemen
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Tambah / Edit Jabatan di Departemen --}}
    <div
        x-show="posModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div
            @click.outside="posModalOpen = false"
            class="bg-white rounded-2xl border border-slate-200 w-full max-w-lg shadow-xl overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold text-slate-900" x-text="posModalMode === 'create' ? 'Tambah Jabatan Baru' : 'Edit Jabatan'"></h3>
                    <p class="text-xs text-slate-500">Departemen: <span class="font-semibold text-indigo-700" x-text="posDeptName"></span></p>
                </div>
                <button type="button" @click="posModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="posFormAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="posModalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Jabatan *</label>
                        <input type="text" name="code" x-model="posForm.code" required placeholder="JAB-IT-SPV" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Jabatan *</label>
                        <input type="text" name="name" x-model="posForm.name" required placeholder="Supervisor / Admin / Operator" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Urutan Level *</label>
                        <input type="number" min="1" max="99" name="level_order" x-model="posForm.level_order" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan Jabatan</label>
                        <input type="text" name="description" x-model="posForm.description" placeholder="Tanggung jawab jabatan..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="pos_is_active" name="is_active" value="1" x-model="posForm.is_active" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="pos_is_active" class="text-sm text-slate-700">Status Jabatan Aktif</label>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="posModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">
                        Simpan Jabatan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection