@extends('layouts.app')

@section('title', 'Master Karyawan')
@section('page_title', 'Master Karyawan')
@section('page_subtitle', 'Kelola data akun login karyawan, foto profil, departemen & jabatan, serta password default tanggal lahir')

@section('content')
<div
    x-data="{
        departments: @js($departments),
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('master.employees.store') }}',
        photoPreviewUrl: null,
        form: {
            nik: '',
            nama: '',
            jenis_kelamin: 'L',
            tanggal_lahir: '',
            department_id: '',
            position_id: '',
            no_hp: '',
            email: '',
            username: '',
            status: 'aktif',
            is_login_enabled: true,
            reset_password: false,
        },
        availablePositions() {
            const dept = this.departments.find(d => String(d.id) === String(this.form.department_id));
            return dept && Array.isArray(dept.positions) ? dept.positions : [];
        },
        onDepartmentChange() {
            const list = this.availablePositions();
            if (!list.some(p => String(p.id) === String(this.form.position_id))) {
                this.form.position_id = list.length ? String(list[0].id) : '';
            }
        },
        handlePhotoChange(event) {
            const file = event.target.files[0];
            if (!file) {
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                this.photoPreviewUrl = e.target.result;
            };
            reader.readAsDataURL(file);
        },
        openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('master.employees.store') }}';
            this.photoPreviewUrl = null;
            if (this.$refs.fotoInput) {
                this.$refs.fotoInput.value = '';
            }
            const firstDept = this.departments.length ? this.departments[0] : null;
            const firstPos = (firstDept && Array.isArray(firstDept.positions) && firstDept.positions.length)
                ? firstDept.positions[0]
                : null;

            this.form = {
                nik: '',
                nama: '',
                jenis_kelamin: 'L',
                tanggal_lahir: '',
                department_id: firstDept ? String(firstDept.id) : '',
                position_id: firstPos ? String(firstPos.id) : '',
                no_hp: '',
                email: '',
                username: '',
                status: 'aktif',
                is_login_enabled: true,
                reset_password: false,
            };
            this.modalOpen = true;
        },
        openEdit(emp, updateUrl, photoUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.photoPreviewUrl = photoUrl || null;
            if (this.$refs.fotoInput) {
                this.$refs.fotoInput.value = '';
            }
            this.form = {
                nik: emp.nik ?? '',
                nama: emp.nama ?? '',
                jenis_kelamin: emp.jenis_kelamin ?? 'L',
                tanggal_lahir: emp.tanggal_lahir ? String(emp.tanggal_lahir).slice(0, 10) : '',
                department_id: emp.department_id ? String(emp.department_id) : '',
                position_id: emp.position_id ? String(emp.position_id) : '',
                no_hp: emp.no_hp ?? '',
                email: emp.email ?? '',
                username: emp.username ?? '',
                status: emp.status ?? 'aktif',
                is_login_enabled: Boolean(emp.is_login_enabled),
                reset_password: false,
            };
            this.modalOpen = true;
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="py-6 px-6 lg:px-8 w-full"
>
    {{-- Ringkasan Karyawan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Total Karyawan</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Status Aktif</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['aktif'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Status Nonaktif</div>
            <div class="mt-1 text-2xl font-bold text-slate-600">{{ $summary['nonaktif'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Akses Login Aktif</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['login_aktif'] }}</div>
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
                <h2 class="text-base font-semibold text-slate-900">Daftar Master Karyawan</h2>
                <p class="text-xs text-slate-500">Password default login menggunakan format tanggal lahir <span class="font-mono font-semibold text-slate-700">DDMMYYYY</span>.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('master.employees.export.excel', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                >
                    Export Excel
                </a>
                <a
                    href="{{ route('master.employees.export.pdf', request()->query()) }}"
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
                    + Tambah Karyawan
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('master.employees.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari NIK, nama, username, jabatan..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="department_id" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Departemen</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) ($filters['department_id'] ?? '') === (string) $dept->id)>
                        {{ $dept->name }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Status</option>
                <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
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
                <a href="{{ route('master.employees.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Data Karyawan --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">Foto</th>
                        <th class="py-3 px-4">NIK & Nama</th>
                        <th class="py-3 px-4">Departemen & Jabatan</th>
                        <th class="py-3 px-4">Username & Login</th>
                        <th class="py-3 px-4">Tgl Lahir</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $emp)
                        @php
                            $initials = collect(explode(' ', trim($emp->nama ?? '')))
                                ->filter()
                                ->take(2)
                                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                ->implode('');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if ($emp->foto_url)
                                    <img
                                        src="{{ $emp->foto_url }}"
                                        alt="Foto {{ $emp->nama }}"
                                        class="w-10 h-10 rounded-full object-cover border border-slate-200"
                                    >
                                @else
                                    <div class="w-10 h-10 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold flex items-center justify-center">
                                        {{ $initials ?: 'EMP' }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-mono text-xs font-semibold text-slate-500">{{ $emp->nik }}</div>
                                <div class="font-medium text-slate-900">{{ $emp->nama }}</div>
                                @if ($emp->email || $emp->no_hp)
                                    <div class="text-xs text-slate-400">{{ $emp->email ?? $emp->no_hp }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs">
                                <div class="font-semibold text-slate-800">{{ $emp->department_name_label }}</div>
                                <div class="text-slate-500">{{ $emp->position_name_label }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs whitespace-nowrap">
                                <div class="font-mono font-semibold text-slate-800">{{ $emp->username ?? '-' }}</div>
                                <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-medium {{ $emp->is_login_enabled ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $emp->is_login_enabled ? 'Login Aktif' : 'Login Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 whitespace-nowrap">
                                {{ optional($emp->tanggal_lahir)->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $emp->status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ ucfirst((string) $emp->status) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click='openEdit(@json($emp), "{{ route('master.employees.update', $emp) }}", @json($emp->foto_url))'
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('master.employees.reset-password', $emp) }}"
                                        onsubmit="return confirm('Reset password {{ $emp->nama }} kembali ke tanggal lahir ({{ optional($emp->tanggal_lahir)->format('dmY') ?? 'DDMMYYYY' }})?')"
                                        class="inline"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="px-2.5 py-1 rounded-lg text-xs font-medium text-amber-700 hover:bg-amber-50 cursor-pointer"
                                        >
                                            Reset Pass
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('master.employees.destroy', $emp) }}"
                                        onsubmit="return confirm('Hapus data karyawan {{ $emp->nama }}?')"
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
                                Belum ada data karyawan. Klik <strong>+ Tambah Karyawan</strong> untuk menambah data baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($employees->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $employees->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $employees->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $employees->total() }}</span>
                    data karyawan
                    (Halaman <span class="font-semibold text-slate-900">{{ $employees->currentPage() }}</span> / {{ $employees->lastPage() }})
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($employees->hasPages())
                <div>
                    {{ $employees->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Karyawan --}}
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
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Tambah Karyawan Baru' : 'Edit Data Karyawan'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- Upload Foto + Preview --}}
                <div class="flex items-center gap-4 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50">
                    <template x-if="photoPreviewUrl">
                        <img :src="photoPreviewUrl" alt="Preview Foto" class="w-16 h-16 rounded-full object-cover border border-slate-300 shrink-0">
                    </template>
                    <template x-if="!photoPreviewUrl">
                        <div class="w-16 h-16 rounded-full bg-indigo-100 text-indigo-700 font-bold text-sm flex items-center justify-center border border-indigo-200 shrink-0">
                            FOTO
                        </div>
                    </template>
                    <div class="flex-1 min-w-0">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Foto Karyawan (JPG, PNG, WEBP — maks 2MB)</label>
                        <input
                            type="file"
                            name="foto"
                            x-ref="fotoInput"
                            @change="handlePhotoChange($event)"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 cursor-pointer"
                        >
                        <p class="text-[11px] text-slate-400 mt-1">Disimpan langsung di <span class="font-mono">public/uploads/karyawan</span> tanpa storage link.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">NIK *</label>
                        <input type="text" name="nik" x-model="form.nik" required placeholder="EMP-001" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="nama" x-model="form.nama" required placeholder="Nama Karyawan" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Jenis Kelamin</label>
                        <select name="jenis_kelamin" x-model="form.jenis_kelamin" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Lahir *</label>
                        <input type="date" name="tanggal_lahir" x-model="form.tanggal_lahir" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Username Login *</label>
                        <input type="text" name="username" x-model="form.username" required placeholder="andi.pratama" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 lowercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Departemen</label>
                        <select
                            name="department_id"
                            x-model="form.department_id"
                            @change="onDepartmentChange()"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            <option value="">-- Pilih Departemen --</option>
                            <template x-for="d in departments" :key="d.id">
                                <option :value="String(d.id)" x-text="d.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Jabatan</label>
                        <select
                            name="position_id"
                            x-model="form.position_id"
                            :disabled="!form.department_id"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 disabled:opacity-60 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            <option value="">-- Pilih Jabatan --</option>
                            <template x-for="p in availablePositions()" :key="p.id">
                                <option :value="String(p.id)" x-text="p.name"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="form.email" placeholder="nama@perusahaan.co.id" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">No. HP</label>
                        <input type="text" name="no_hp" x-model="form.no_hp" placeholder="0812..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Status Karyawan *</label>
                        <select name="status" x-model="form.status" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-6 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_login_enabled" value="1" x-model="form.is_login_enabled" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Izinkan Login Aplikasi</span>
                    </label>

                    <template x-if="modalMode === 'edit'">
                        <label class="inline-flex items-center gap-2 text-sm text-amber-700 cursor-pointer">
                            <input type="checkbox" name="reset_password" value="1" x-model="form.reset_password" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <span>Reset Password ke Tanggal Lahir (DDMMYYYY)</span>
                        </label>
                    </template>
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