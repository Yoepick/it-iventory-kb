@extends('layouts.app')

@section('title', 'Role & Hak Akses Menu')
@section('page_title', 'Master Role & Hak Akses Menu')
@section('page_subtitle', 'Atur hak akses menu, otorisasi approval berjenjang, serta penautan Role ke Departemen, Jabatan, dan Karyawan')

@section('content')
<div
    x-data="{
        menuCatalog: @js($menuCatalog),
        departments: @js($departments),
        positions: @js($positions),
        levelCatalog: @js($levelCatalog),
        roleModalOpen: false,
        linkModalOpen: false,
        employeesModalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.roles.store') }}',
        linkAction: '',
        activeRoleName: '',
        activeRoleId: null,
        activeRoleEmployees: [],
        employeeSearch: '',
        syncEmployees: false,
        form: {
            code: '',
            name: '',
            description: '',
            is_active: true,
            permissions: {},
            mappings: [],
        },
        linkMappings: [],
        initEmptyPermissions() {
            const perms = {};
            Object.keys(this.menuCatalog).forEach(key => {
                perms[key] = {
                    can_view: false,
                    can_create: false,
                    can_update: false,
                    can_delete: false,
                    can_approve_l1: false,
                    can_approve_l2: false,
                    can_lock: false,
                };
            });
            return perms;
        },
        filteredPositions(departmentId) {
            if (!departmentId) return this.positions;
            return this.positions.filter(p => !p.department_id || String(p.department_id) === String(departmentId));
        },
        get filteredRoleEmployees() {
            const q = this.employeeSearch.trim().toLowerCase();
            if (!q) return this.activeRoleEmployees;
            return this.activeRoleEmployees.filter(emp =>
                String(emp.nik || '').toLowerCase().includes(q) ||
                String(emp.nama || '').toLowerCase().includes(q) ||
                String(emp.username || '').toLowerCase().includes(q) ||
                String(emp.email || '').toLowerCase().includes(q) ||
                String(emp.department?.name || '').toLowerCase().includes(q) ||
                String(emp.position?.name || emp.jabatan || '').toLowerCase().includes(q)
            );
        },
        onMappingPositionChange(row) {
            if (!row.position_id) return;
            const pos = this.positions.find(p => String(p.id) === String(row.position_id));
            if (pos) {
                if (pos.department_id && !row.department_id) {
                    row.department_id = String(pos.department_id);
                }
                if (pos.level && !row.hierarchy_level) {
                    row.hierarchy_level = String(pos.level);
                }
            }
        },
        addMappingRow(targetList) {
            targetList.push({
                department_id: '',
                position_id: '',
                hierarchy_level: '',
            });
        },
        removeMappingRow(targetList, idx) {
            if (targetList.length > 1) {
                targetList.splice(idx, 1);
            } else {
                targetList[0] = { department_id: '', position_id: '', hierarchy_level: '' };
            }
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.roles.store') }}';
            this.syncEmployees = false;
            this.form = {
                code: '',
                name: '',
                description: '',
                is_active: true,
                permissions: this.initEmptyPermissions(),
                mappings: [{ department_id: '', position_id: '', hierarchy_level: '' }],
            };
            this.roleModalOpen = true;
        },
        openEdit(role, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.syncEmployees = false;

            const perms = this.initEmptyPermissions();
            (role.permissions || []).forEach(p => {
                if (perms[p.menu_key]) {
                    perms[p.menu_key] = {
                        can_view: Boolean(p.can_view),
                        can_create: Boolean(p.can_create),
                        can_update: Boolean(p.can_update),
                        can_delete: Boolean(p.can_delete),
                        can_approve_l1: Boolean(p.can_approve_l1),
                        can_approve_l2: Boolean(p.can_approve_l2),
                        can_lock: Boolean(p.can_lock),
                    };
                }
            });

            const maps = (role.department_positions && role.department_positions.length)
                ? role.department_positions.map(m => ({
                    department_id: m.department_id ? String(m.department_id) : '',
                    position_id: m.position_id ? String(m.position_id) : '',
                    hierarchy_level: m.hierarchy_level ? String(m.hierarchy_level) : '',
                }))
                : [{ department_id: '', position_id: '', hierarchy_level: '' }];

            this.form = {
                code: role.code ?? '',
                name: role.name ?? '',
                description: role.description ?? '',
                is_active: Boolean(role.is_active),
                permissions: perms,
                mappings: maps,
            };
            this.roleModalOpen = true;
        },
        openLinkModal(role, syncUrl) {
            this.activeRoleName = `${role.code} — ${role.name}`;
            this.linkAction = syncUrl;
            this.syncEmployees = false;
            this.linkMappings = (role.department_positions && role.department_positions.length)
                ? role.department_positions.map(m => ({
                    department_id: m.department_id ? String(m.department_id) : '',
                    position_id: m.position_id ? String(m.position_id) : '',
                    hierarchy_level: m.hierarchy_level ? String(m.hierarchy_level) : '',
                }))
                : [{ department_id: '', position_id: '', hierarchy_level: '' }];
            this.linkModalOpen = true;
        },
        openEmployeesModal(role) {
            this.activeRoleId = role.id;
            this.activeRoleName = `${role.code} — ${role.name}`;
            this.activeRoleEmployees = role.karyawan || [];
            this.employeeSearch = '';
            this.employeesModalOpen = true;
        }
    }"
    @keydown.escape.window="roleModalOpen = false; linkModalOpen = false; employeesModalOpen = false"
    class="py-6 px-6 lg:px-8 w-ful"
>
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

    {{-- Toolbar Filter & Tambah Role --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Role & Matriks Otorisasi</h2>
                <p class="text-xs text-slate-500">Klik jumlah karyawan pada kolom <strong>Karyawan Tertaut</strong> untuk melihat siapa saja pengguna yang memiliki role tersebut.</p>
            </div>

            <button
                type="button"
                @click="openCreate()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer"
            >
                + Tambah Role Baru
            </button>
        </div>

        <form method="GET" action="{{ route('master.roles.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari kode, nama role, deskripsi..."
                class="sm:col-span-2 rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Status</option>
                <option value="1" @selected(($filters['status'] ?? '') === '1')>Aktif</option>
                <option value="0" @selected(($filters['status'] ?? '') === '0')>Nonaktif</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 transition cursor-pointer">
                    Filter
                </button>
                <a href="{{ route('master.roles.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Role, Tautan Departemen/Jabatan, & Karyawan Tertaut --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Kode & Nama Role</th>
                        <th class="py-3 px-4">Tautan Departemen & Jabatan Level</th>
                        <th class="py-3 px-4">Ringkasan Hak Akses</th>
                        <th class="py-3 px-4 text-center">Karyawan Tertaut</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-3 px-4">
                                <div class="font-mono text-xs font-bold text-indigo-700">{{ $role->code }}</div>
                                <div class="font-semibold text-slate-900">{{ $role->name }}</div>
                                @if ($role->description)
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $role->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs">
                                @if ($role->departmentPositions->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($role->departmentPositions as $map)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-700">
                                                <strong class="text-slate-900">{{ $map->department?->name ?? 'Semua Dept' }}</strong>
                                                <span>·</span>
                                                <span>{{ $map->position?->name ?? 'Semua Jabatan' }}</span>
                                                @if ($map->hierarchy_level)
                                                    <span class="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 font-semibold">
                                                        Lv.{{ $map->hierarchy_level }}
                                                    </span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Belum ditautkan ke departemen/jabatan</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs">
                                @php
                                    $viewCount = $role->permissions->where('can_view', true)->count();
                                    $hasAppr1 = $role->permissions->where('can_approve_l1', true)->isNotEmpty();
                                    $hasAppr2 = $role->permissions->where('can_approve_l2', true)->isNotEmpty();
                                    $hasLock = $role->permissions->where('can_lock', true)->isNotEmpty();
                                @endphp
                                <div class="font-medium text-slate-700">{{ $viewCount }} Menu Aktif</div>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @if ($hasAppr1)
                                        <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 font-semibold">Appr. Tahap 1</span>
                                    @endif
                                    @if ($hasAppr2)
                                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-semibold">Appr. Tahap 2</span>
                                    @endif
                                    @if ($hasLock)
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-semibold">Lock SO</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    @click='openEmployeesModal(@json($role))'
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition cursor-pointer {{ $role->karyawan_count > 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                                    title="Klik untuk melihat daftar karyawan yang tertaut ke role ini"
                                >
                                    <span>{{ $role->karyawan_count }} orang</span>
                                    <span class="underline text-[11px]">Lihat</span>
                                </button>
                                @if ($role->karyawan->isNotEmpty())
                                    <div class="text-[11px] text-slate-500 mt-1 max-w-[180px] truncate mx-auto">
                                        {{ $role->karyawan->take(2)->pluck('nama')->implode(', ') }}{{ $role->karyawan_count > 2 ? ', ...' : '' }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if ($role->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        @click='openEmployeesModal(@json($role))'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium border border-slate-300/90 text-slate-700 hover:bg-slate-50 cursor-pointer"
                                    >
                                        Karyawan ({{ $role->karyawan_count }})
                                    </button>

                                    <button
                                        type="button"
                                        @click='openLinkModal(@json($role), "{{ route('master.roles.sync-mappings', $role) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 cursor-pointer"
                                    >
                                        Tautkan Dept & Jabatan
                                    </button>

                                    <button
                                        type="button"
                                        @click='openEdit(@json($role), "{{ route('master.roles.update', $role) }}")'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    >
                                        Edit Akses
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.roles.destroy', $role) }}"
                                        onsubmit="return confirm('Hapus role {{ $role->name }}?')"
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
                                Belum ada data Role. Klik <strong>+ Tambah Role Baru</strong> untuk membuat role.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $roles->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Daftar Karyawan yang Tertaut ke Role --}}
    <div
        x-show="employeesModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.outside="employeesModalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-4xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Daftar Karyawan Tertaut pada Role</h3>
                    <p class="text-xs text-indigo-700 font-semibold mt-0.5" x-text="activeRoleName + ' (' + activeRoleEmployees.length + ' karyawan)'"></p>
                </div>
                <button type="button" @click="employeesModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <div class="p-6 space-y-4 overflow-y-auto">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <input
                        type="text"
                        x-model="employeeSearch"
                        placeholder="Cari NIK, nama karyawan, username, departemen, jabatan..."
                        class="w-full sm:w-80 rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 outline-none"
                    >

                    @if (Route::has('master.employees.index'))
                        <a
                            :href="`{{ route('master.employees.index') }}?role_id=${activeRoleId}`"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Buka di Menu Master Karyawan ↗
                        </a>
                    @endif
                </div>

                <div class="border border-slate-200 rounded-xl overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                                <th class="py-2.5 px-3">NIK</th>
                                <th class="py-2.5 px-3">Nama Karyawan</th>
                                <th class="py-2.5 px-3">Username / Email</th>
                                <th class="py-2.5 px-3">Departemen</th>
                                <th class="py-2.5 px-3">Jabatan</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                                <th class="py-2.5 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="emp in filteredRoleEmployees" :key="emp.id">
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3 font-mono font-semibold text-slate-800" x-text="emp.nik || '-'"></td>
                                    <td class="py-2.5 px-3 font-semibold text-slate-900" x-text="emp.nama"></td>
                                    <td class="py-2.5 px-3 text-slate-600">
                                        <div class="font-mono text-[11px]" x-text="emp.username || '-'"></div>
                                        <div class="text-[11px] text-slate-400" x-text="emp.email || ''"></div>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-700" x-text="emp.department ? `${emp.department.code} — ${emp.department.name}` : '-'"></td>
                                    <td class="py-2.5 px-3 text-slate-700" x-text="emp.position ? `${emp.position.code} — ${emp.position.name}` : (emp.jabatan || '-')"></td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span
                                            class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold"
                                            :class="Number(emp.status_aktif) === 1 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500'"
                                            x-text="Number(emp.status_aktif) === 1 ? 'Aktif' : 'Nonaktif'"
                                        ></span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        <form
                                            method="POST"
                                            :action="`{{ url('/master/roles') }}/${activeRoleId}/detach-employee/${emp.id}`"
                                            onsubmit="return confirm('Lepas tautan role dari karyawan ini?')"
                                            class="inline"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">
                                                Lepas Role
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="filteredRoleEmployees.length === 0">
                                <td colspan="7" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada karyawan yang tertaut pada role ini (atau tidak cocok dengan kata kunci pencarian).
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end shrink-0">
                <button type="button" @click="employeesModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Khusus Tautkan Role ke Departemen & Jabatan Level --}}
    <div
        x-show="linkModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.outside="linkModalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-3xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Tautkan Role ke Departemen & Jabatan Level</h3>
                    <p class="text-xs text-indigo-700 font-semibold mt-0.5" x-text="activeRoleName"></p>
                </div>
                <button type="button" @click="linkModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="linkAction" method="POST" class="p-6 space-y-5 overflow-y-auto">
                @csrf

                <div class="flex items-center justify-between">
                    <p class="text-xs text-slate-500">
                        Pilih kombinasi <strong>Departemen</strong>, <strong>Jabatan</strong>, dan/atau <strong>Level Jabatan</strong> yang berhak menerima role ini.
                    </p>
                    <button
                        type="button"
                        @click="addMappingRow(linkMappings)"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 cursor-pointer"
                    >
                        + Tambah Tautan
                    </button>
                </div>

                <div class="space-y-2.5">
                    <template x-for="(row, idx) in linkMappings" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/50 items-end">
                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-medium text-slate-600 mb-1">Departemen</label>
                                <select
                                    :name="`mappings[${idx}][department_id]`"
                                    x-model="row.department_id"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                >
                                    <option value="">-- Semua Departemen --</option>
                                    <template x-for="d in departments" :key="d.id">
                                        <option :value="String(d.id)" x-text="d.code + ' — ' + d.name"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan</label>
                                <select
                                    :name="`mappings[${idx}][position_id]`"
                                    x-model="row.position_id"
                                    @change="onMappingPositionChange(row)"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                >
                                    <option value="">-- Semua Jabatan --</option>
                                    <template x-for="p in filteredPositions(row.department_id)" :key="p.id">
                                        <option :value="String(p.id)" x-text="p.code + ' — ' + p.name"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-medium text-slate-600 mb-1">Level Jabatan</label>
                                <select
                                    :name="`mappings[${idx}][hierarchy_level]`"
                                    x-model="row.hierarchy_level"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                >
                                    <option value="">-- Semua Level --</option>
                                    <template x-for="(label, lvl) in levelCatalog" :key="lvl">
                                        <option :value="String(lvl)" x-text="label"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="sm:col-span-1 flex justify-end">
                                <button
                                    type="button"
                                    @click="removeMappingRow(linkMappings, idx)"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                    title="Hapus baris"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-xs text-indigo-900 cursor-pointer">
                    <input type="checkbox" name="sync_employees" value="1" x-model="syncEmployees" class="mt-0.5 rounded border-indigo-300 text-indigo-600">
                    <span>
                        <strong>Terapkan langsung ke karyawan aktif yang cocok</strong><br>
                        <span class="text-indigo-700">Memperbarui kolom role pada seluruh karyawan aktif yang departemen & jabatannya sesuai daftar di atas.</span>
                    </span>
                </label>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" @click="linkModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 cursor-pointer">
                        Simpan Tautan Role
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Buat / Edit Role + Matriks Menu + Tautan Departemen/Jabatan --}}
    <div
        x-show="roleModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.outside="roleModalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-5xl shadow-xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Role & Hak Akses Baru' : 'Edit Role, Hak Akses & Tautan Jabatan'"></h3>
                <button type="button" @click="roleModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-6 overflow-y-auto">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- Identitas Role --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Role *</label>
                        <input type="text" name="code" x-model="form.code" required placeholder="ROLE-MKT-SPV" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Role *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Supervisor Marketing" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi</label>
                        <input type="text" name="description" x-model="form.description" placeholder="Otorisasi SO & Approval Tahap 1" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                </div>

                {{-- Bagian Tautan Departemen & Jabatan Level --}}
                <div class="space-y-2.5 pt-3 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Tautan Departemen & Level Jabatan</h4>
                            <p class="text-[11px] text-slate-500">Hubungkan role ini dengan departemen, jabatan, atau level jabatan tertentu.</p>
                        </div>
                        <button type="button" @click="addMappingRow(form.mappings)" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 cursor-pointer">
                            + Tambah Baris Tautan
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(row, idx) in form.mappings" :key="idx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-2.5 rounded-xl border border-slate-200 bg-slate-50/40 items-end">
                                <div class="sm:col-span-4">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Departemen</label>
                                    <select :name="`mappings[${idx}][department_id]`" x-model="row.department_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">-- Semua Departemen --</option>
                                        <template x-for="d in departments" :key="d.id">
                                            <option :value="String(d.id)" x-text="d.code + ' — ' + d.name"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan</label>
                                    <select :name="`mappings[${idx}][position_id]`" x-model="row.position_id" @change="onMappingPositionChange(row)" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">-- Semua Jabatan --</option>
                                        <template x-for="p in filteredPositions(row.department_id)" :key="p.id">
                                            <option :value="String(p.id)" x-text="p.code + ' — ' + p.name"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Level Jabatan</label>
                                    <select :name="`mappings[${idx}][hierarchy_level]`" x-model="row.hierarchy_level" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">-- Semua Level --</option>
                                        <template x-for="(label, lvl) in levelCatalog" :key="lvl">
                                            <option :value="String(lvl)" x-text="label"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="sm:col-span-1 flex justify-end">
                                    <button type="button" @click="removeMappingRow(form.mappings, idx)" class="px-2.5 py-1.5 rounded-lg text-xs text-rose-600 hover:bg-rose-50 cursor-pointer">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Matriks Hak Akses Menu --}}
                <div class="space-y-2.5 pt-3 border-t border-slate-200">
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Matriks Hak Akses Menu</h4>
                    <div class="border border-slate-200 rounded-xl overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                                    <th class="py-2.5 px-3">Modul / Menu</th>
                                    <th class="py-2.5 px-2 text-center">Lihat</th>
                                    <th class="py-2.5 px-2 text-center">Tambah</th>
                                    <th class="py-2.5 px-2 text-center">Ubah</th>
                                    <th class="py-2.5 px-2 text-center">Hapus</th>
                                    <th class="py-2.5 px-2 text-center text-sky-700">Appr. L1</th>
                                    <th class="py-2.5 px-2 text-center text-amber-700">Appr. L2</th>
                                    <th class="py-2.5 px-2 text-center text-indigo-700">Lock</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(menuLabel, menuKey) in menuCatalog" :key="menuKey">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-2 px-3 font-medium text-slate-800" x-text="menuLabel"></td>
                                        <td class="py-2 px-2 text-center">
                                            <input type="checkbox" :name="`permissions[${menuKey}][can_view]`" value="1" x-model="form.permissions[menuKey].can_view" class="rounded border-slate-300 text-indigo-600">
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <input type="checkbox" :name="`permissions[${menuKey}][can_create]`" value="1" x-model="form.permissions[menuKey].can_create" class="rounded border-slate-300 text-indigo-600">
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <input type="checkbox" :name="`permissions[${menuKey}][can_update]`" value="1" x-model="form.permissions[menuKey].can_update" class="rounded border-slate-300 text-indigo-600">
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <input type="checkbox" :name="`permissions[${menuKey}][can_delete]`" value="1" x-model="form.permissions[menuKey].can_delete" class="rounded border-slate-300 text-indigo-600">
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <input type="checkbox" :name="`permissions[${menuKey}][can_approve_l1]`" value="1" x-model="form.permissions[menuKey].can_approve_l1" class="rounded border-slate-300 text-sky-600">
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <input type="checkbox" :name="`permissions[${menuKey}][can_approve_l2]`" value="1" x-model="form.permissions[menuKey].can_approve_l2" class="rounded border-slate-300 text-amber-600">
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <input type="checkbox" :name="`permissions[${menuKey}][can_lock]`" value="1" x-model="form.permissions[menuKey].can_lock" class="rounded border-slate-300 text-indigo-600">
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200">
                    <div class="flex flex-wrap items-center gap-4 text-xs">
                        <label class="inline-flex items-center gap-2 text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-indigo-600">
                            <span>Role Aktif</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-indigo-700 font-medium cursor-pointer">
                            <input type="checkbox" name="sync_employees" value="1" x-model="syncEmployees" class="rounded border-indigo-300 text-indigo-600">
                            <span>Sinkronkan role ke karyawan aktif yang cocok</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="roleModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 cursor-pointer">
                            Simpan Role & Akses
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection