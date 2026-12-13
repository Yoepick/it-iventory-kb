<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — IT Inventory Kawasan Berikat</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full antialiased text-slate-800 bg-slate-50">
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
    {{-- Panel Visual & Informasi Sistem (Desktop) --}}
    <div class="hidden lg:flex lg:col-span-6 xl:col-span-7 relative overflow-hidden bg-slate-900 text-white p-10 xl:p-14 flex-col justify-between">
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-indigo-600/25 blur-3xl"></div>
        <div class="absolute -bottom-28 -left-20 w-96 h-96 rounded-full bg-emerald-500/20 blur-3xl"></div>

        <div class="relative z-10 flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-indigo-500 text-white font-bold text-base flex items-center justify-center shadow-lg shadow-indigo-600/30">
                KB
            </div>
            <div>
                <div class="text-base font-bold tracking-wide">IT INVENTORY KAWASAN BERIKAT</div>
                <div class="text-xs text-slate-400">Sistem Persediaan, Produksi & Kepabeanan • Laravel 13</div>
            </div>
        </div>

        <div class="relative z-10 space-y-6 my-auto">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-medium bg-emerald-500/15 text-emerald-300 border border-emerald-400/25">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Akses Terkendali • Audit Trail Aktif
            </div>

            <h1 class="text-3xl xl:text-4xl font-bold leading-tight text-white">
                Kontrol Mutasi Barang & Dokumen Pabean Secara Terpadu.
            </h1>

            <p class="text-sm xl:text-base text-slate-300 max-w-xl leading-relaxed">
                Kelola alur mulai dari <span class="text-white font-medium">Sales Order</span>, <span class="text-white font-medium">BOM</span>, <span class="text-white font-medium">Purchase Order</span>, penerimaan/pengeluaran dokumen BC, hingga mutasi bahan baku, barang setengah jadi, dan barang jadi.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                    <div class="text-xs text-slate-400">Alur Stok</div>
                    <div class="mt-1 text-sm font-semibold text-white">Real-Time Ledger</div>
                </div>
                <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                    <div class="text-xs text-slate-400">Kepabeanan</div>
                    <div class="mt-1 text-sm font-semibold text-white">BC & CEISA Ready</div>
                </div>
                <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                    <div class="text-xs text-slate-400">Pelaporan</div>
                    <div class="mt-1 text-sm font-semibold text-white">PDF & Excel</div>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-xs text-slate-400 flex items-center justify-between border-t border-white/10 pt-5">
            <span>Waktu Server (WIB): {{ now()->format('d/m/Y H:i') }}</span>
            <span>Keamanan Sesi Aktif</span>
        </div>
    </div>

    {{-- Form Login Dinamis --}}
    <div class="lg:col-span-6 xl:col-span-5 flex items-center justify-center p-6 sm:p-10 bg-white">
        <div
            class="w-full max-w-md space-y-6"
            x-data="{
                loginInput: @js(old('login', '')),
                passwordInput: '',
                showPassword: false,
                capsLockOn: false,
                submitting: false,
                get loginHint() {
                    if (!this.loginInput.trim()) return 'Masukkan email atau username akun Anda.';
                    return this.loginInput.includes('@')
                        ? 'Terdeteksi format Email'
                        : 'Terdeteksi format Username';
                },
                checkCaps(event) {
                    if (typeof event.getModifierState === 'function') {
                        this.capsLockOn = event.getModifierState('CapsLock');
                    }
                }
            }"
        >
            {{-- Header Mobile --}}
            <div class="lg:hidden flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white font-bold flex items-center justify-center">
                    KB
                </div>
                <div>
                    <div class="text-sm font-bold text-slate-900">IT INVENTORY KAWASAN BERIKAT</div>
                    <div class="text-xs text-slate-500">Masuk ke Portal Operasional</div>
                </div>
            </div>

            <div>
                <h2 class="text-2xl font-bold text-slate-900">Masuk ke Sistem</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Gunakan akun terdaftar untuk mengakses master data, transaksi, dan laporan.
                </p>
            </div>

            @if (session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('login.attempt') }}"
                @submit="submitting = true"
                class="space-y-4"
            >
                @csrf

                {{-- Email atau Username --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="login" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                            Email atau Username
                        </label>
                        <span class="text-[11px] font-medium text-indigo-600" x-text="loginHint"></span>
                    </div>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        x-model="loginInput"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="nama@perusahaan.co.id atau username"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition"
                    >
                </div>

                {{-- Password --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                            Password
                        </label>
                        <span
                            x-show="capsLockOn"
                            x-cloak
                            class="text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-md"
                        >
                            Caps Lock Aktif
                        </span>
                    </div>

                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            :type="showPassword ? 'text' : 'password'"
                            x-model="passwordInput"
                            @keyup="checkCaps($event)"
                            @keydown="checkCaps($event)"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition"
                        >

                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                            :title="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        >
                            <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Remember Me --}}
                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            @checked(old('remember'))
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        >
                        <span>Ingat perangkat ini</span>
                    </label>
                </div>

                {{-- Tombol Submit --}}
                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-sm font-semibold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer"
                >
                    <svg
                        x-show="submitting"
                        x-cloak
                        class="w-4 h-4 animate-spin"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Memverifikasi kredensial...' : 'Masuk ke Aplikasi'">Masuk ke Aplikasi</span>
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>