<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — IT Inventory Kawasan Berikat</title>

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
@php
    $authUser = auth()->user();
    $activeRole = null;

    if ($authUser) {
        try {
            if (method_exists($authUser, 'effectiveRole')) {
                $activeRole = $authUser->effectiveRole();
            }
        } catch (\Throwable) {
        }

        if (! $activeRole && ! empty($authUser->role_id) && class_exists(\App\Models\Role::class)) {
            try {
                $activeRole = \App\Models\Role::find($authUser->role_id);
            } catch (\Throwable) {
            }
        }

        if (! $activeRole && isset($authUser->role)) {
            $activeRole = $authUser->role;
        }
    }

    $safeMenuCheck = static function ($role, string $menuKey, string $actionKey): bool {
        if (! $role || ! method_exists($role, 'canAccessMenu')) {
            return false;
        }
        try {
            return (bool) $role->canAccessMenu($menuKey, $actionKey);
        } catch (\Throwable) {
            return false;
        }
    };

    $canSeeMenu = static function (?string $menuKey) use ($activeRole, $safeMenuCheck): bool {
        if (! $menuKey) {
            return true;
        }
        if (! $activeRole) {
            return true;
        }
        if (isset($activeRole->is_active) && ! $activeRole->is_active) {
            return false;
        }
        $code = strtoupper((string) ($activeRole->code ?? ''));
        if ($code === 'ROLE-SUPERADMIN' || $code === 'SUPERADMIN') {
            return true;
        }

        return $safeMenuCheck($activeRole, $menuKey, 'view');
    };

    $roleCodeUpper = strtoupper((string) ($activeRole->code ?? ''));
    $isRoleActive = ! $activeRole || ! isset($activeRole->is_active) || (bool) $activeRole->is_active;

    $hasApprovalRole = $isRoleActive && (
        in_array($roleCodeUpper, ['ROLE-SUPERADMIN', 'SUPERADMIN'], true)
        || $safeMenuCheck($activeRole, 'approval_center', 'approve_l1')
        || $safeMenuCheck($activeRole, 'approval_center', 'approve_l2')
        || $safeMenuCheck($activeRole, 'approval_center', 'lock')
        || $safeMenuCheck($activeRole, 'sales_orders', 'approve_l1')
        || $safeMenuCheck($activeRole, 'sales_orders', 'approve_l2')
        || $safeMenuCheck($activeRole, 'purchase_requisitions', 'approve_l1')
        || str_contains($roleCodeUpper, 'APPROV')
        || str_contains($roleCodeUpper, 'MANAGER')
        || str_contains($roleCodeUpper, 'MGR')
        || str_contains($roleCodeUpper, 'DIR')
        || str_contains($roleCodeUpper, 'ADMIN')
    );

    $hasRequesterRole = $isRoleActive && (
        ! $activeRole
        || $safeMenuCheck($activeRole, 'sales_orders', 'create')
        || $safeMenuCheck($activeRole, 'sales_orders', 'view')
        || $safeMenuCheck($activeRole, 'purchase_requisitions', 'create')
        || $safeMenuCheck($activeRole, 'purchase_requisitions', 'view')
        || $safeMenuCheck($activeRole, 'approval_center', 'view')
        || str_contains($roleCodeUpper, 'SALES')
        || str_contains($roleCodeUpper, 'MKT')
        || str_contains($roleCodeUpper, 'MARKETING')
        || str_contains($roleCodeUpper, 'PPIC')
        || str_contains($roleCodeUpper, 'PURCHAS')
        || str_contains($roleCodeUpper, 'USER')
        || str_contains($roleCodeUpper, 'STAFF')
        || str_contains($roleCodeUpper, 'OPR')
    );

    $notifFeedUrl = \Illuminate\Support\Facades\Route::has('transaksi.sales-orders.notifications.feed')
        ? route('transaksi.sales-orders.notifications.feed')
        : (\Illuminate\Support\Facades\Route::has('transaksi.approval.notifications.feed')
            ? route('transaksi.approval.notifications.feed')
            : url('/transaksi/sales-order/notifications/feed'));

    $notifReadUrl = \Illuminate\Support\Facades\Route::has('transaksi.sales-orders.notifications.read')
        ? route('transaksi.sales-orders.notifications.read')
        : (\Illuminate\Support\Facades\Route::has('transaksi.approval.notifications.read')
            ? route('transaksi.approval.notifications.read')
            : url('/transaksi/sales-order/notifications/read'));

    $approvalIndexUrl = \Illuminate\Support\Facades\Route::has('transaksi.approval.index')
        ? route('transaksi.approval.index')
        : url('/transaksi/approval');

    $approvalPrUrl = \Illuminate\Support\Facades\Route::has('transaksi.approval.index')
        ? route('transaksi.approval.index', ['doc' => 'pr'])
        : url('/transaksi/approval?doc=pr');

    $initialPendingSoCount = \Illuminate\Support\Facades\Schema::hasTable('sales_orders')
        ? \App\Models\SalesOrder::where('status', 'pending_approval')->count()
        : 0;

    $initialPendingProdPrCount = \Illuminate\Support\Facades\Schema::hasTable('purchase_requisitions')
        ? \App\Models\PurchaseRequisition::where('status', 'pending_approval')->where('pr_type', 'production')->count()
        : 0;

    $initialPendingNonProdPrCount = \Illuminate\Support\Facades\Schema::hasTable('purchase_requisitions')
        ? \App\Models\PurchaseRequisition::where('status', 'pending_approval')->where('pr_type', 'non_production')->count()
        : 0;

    $initialPendingPrCount = $initialPendingProdPrCount + $initialPendingNonProdPrCount;

    $initialUnreadCount = \Illuminate\Support\Facades\Schema::hasTable('approval_notifications')
        ? \App\Models\ApprovalNotification::where('is_read', false)->count()
        : 0;

    $canSeeApprovalNotif = (bool) ($authUser && ($hasApprovalRole || $hasRequesterRole) && $notifFeedUrl !== '');
@endphp
<body
    class="h-full text-slate-800 antialiased bg-slate-50 selection:bg-indigo-600 selection:text-white"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: false,
        navigating: false,
        showSuccessAlert: {{ session('success') ? 'true' : 'false' }},
        showErrorAlert: {{ session('error') ? 'true' : 'false' }},
        openGroups: {
            master: {{ request()->routeIs('master.*') ? 'true' : 'false' }},
            transaksi: {{ request()->routeIs('transaksi.*') ? 'true' : 'false' }},
            produksi: {{ request()->routeIs('produksi.*') ? 'true' : 'false' }},
            laporan: {{ request()->routeIs('laporan.*') ? 'true' : 'false' }},
        },
        notifEnabled: @js($canSeeApprovalNotif),
        notifFeedUrl: @js($notifFeedUrl),
        notifReadUrl: @js($notifReadUrl),
        approvalUrl: @js($approvalIndexUrl),
        approvalPrUrl: @js($approvalPrUrl),
        csrfToken: '{{ csrf_token() }}',
        bellOpen: false,
        unreadCount: {{ (int) $initialUnreadCount }},
        pendingSoCount: {{ (int) $initialPendingSoCount }},
        pendingPrCount: {{ (int) $initialPendingPrCount }},
        pendingProdPrCount: {{ (int) $initialPendingProdPrCount }},
        pendingNonProdPrCount: {{ (int) $initialPendingNonProdPrCount }},
        lastNotifId: 0,
        notifications: [],
        toasts: [],
        pollTimer: null,
        init() {
            window.addEventListener('beforeunload', () => {
                this.navigating = true;
            });
            window.addEventListener('pageshow', () => {
                this.navigating = false;
            });

            if (this.notifEnabled && this.notifFeedUrl) {
                this.pollNotifications(true);
                this.pollTimer = setInterval(() => {
                    this.pollNotifications(false);
                }, 6000);
            }
        },
        async pollNotifications(isInitial = false) {
            if (!this.notifEnabled || !this.notifFeedUrl) return;
            try {
                const params = new URLSearchParams({ after_id: isInitial ? 0 : this.lastNotifId });
                const res = await fetch(`${this.notifFeedUrl}?${params.toString()}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                if (!res.ok) return;
                const data = await res.json();

                this.unreadCount = Number(data.unread_count || 0);
                if (typeof data.pending_so_count !== 'undefined') {
                    this.pendingSoCount = Number(data.pending_so_count || 0);
                }
                if (typeof data.pending_pr_count !== 'undefined') {
                    this.pendingPrCount = Number(data.pending_pr_count || 0);
                }
                if (typeof data.pending_prod_pr_count !== 'undefined') {
                    this.pendingProdPrCount = Number(data.pending_prod_pr_count || 0);
                }
                if (typeof data.pending_non_prod_pr_count !== 'undefined') {
                    this.pendingNonProdPrCount = Number(data.pending_non_prod_pr_count || 0);
                }
                if (Array.isArray(data.notifications)) {
                    this.notifications = data.notifications.slice(0, 12);
                }
                if (Number(data.last_id || 0) > this.lastNotifId) {
                    this.lastNotifId = Number(data.last_id);
                }
                if (!isInitial && Array.isArray(data.new_notifications) && data.new_notifications.length > 0) {
                    data.new_notifications.slice(0, 3).forEach(item => this.pushToast(item));
                }
            } catch (_) {}
        },
        pushToast(item) {
            const toastId = item.id + '-' + Date.now();
            this.toasts.unshift({ ...item, toastId });
            if (this.toasts.length > 3) {
                this.toasts = this.toasts.slice(0, 3);
            }
            setTimeout(() => this.dismissToast(toastId), 6000);
        },
        dismissToast(toastId) {
            this.toasts = this.toasts.filter(t => t.toastId !== toastId);
        },
        async markNotificationsRead(ids = []) {
            if (!this.notifEnabled || !this.notifReadUrl) return;
            try {
                const payload = Array.isArray(ids) && ids.length > 0 ? { ids } : {};
                const res = await fetch(this.notifReadUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                if (!res.ok) return;
                const data = await res.json();
                this.unreadCount = Number(data.unread_count || 0);
                if (Array.isArray(ids) && ids.length > 0) {
                    const idSet = new Set(ids.map(Number));
                    this.notifications = this.notifications.map(n => idSet.has(Number(n.id)) ? { ...n, is_read: true } : n);
                } else {
                    this.notifications = this.notifications.map(n => ({ ...n, is_read: true }));
                }
            } catch (_) {}
        },
        resolveTargetUrl(item) {
            if (item && item.url) return item.url;
            if (item && item.module_key === 'purchase_requisitions') {
                return this.approvalPrUrl || this.approvalUrl;
            }
            return this.approvalUrl;
        },
        async openNotificationItem(item) {
            this.bellOpen = false;
            if (item && item.id && !item.is_read) {
                await this.markNotificationsRead([item.id]);
            }
            const targetUrl = this.resolveTargetUrl(item);
            if (targetUrl && targetUrl !== '#') {
                window.location.href = targetUrl;
            }
        },
        notifDotClass(ev, item = null) {
            if (item && item.is_non_production_pr && ev === 'submitted') return 'bg-amber-500';
            if (ev === 'submitted') return 'bg-amber-400';
            if (ev === 'approved_l1') return 'bg-sky-400';
            if (ev === 'approved_l2' || ev === 'approved') return 'bg-emerald-400';
            if (ev === 'locked') return 'bg-indigo-400';
            if (ev === 'rejected' || ev === 'unlocked') return 'bg-rose-400';
            return 'bg-slate-400';
        }
    }"
>
    {{-- Toast Notifikasi Real-Time --}}
    <div
        x-show="notifEnabled && toasts.length > 0"
        x-cloak
        class="fixed top-20 right-4 z-[60] w-full max-w-sm space-y-2 pointer-events-none"
    >
        <template x-for="toast in toasts" :key="toast.toastId">
            <div class="pointer-events-auto rounded-2xl border border-slate-200 bg-white/95 backdrop-blur-md shadow-xl p-3.5 transition">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="h-2.5 w-2.5 rounded-full shrink-0 animate-ping" :class="toast.is_non_production_pr ? 'bg-amber-500' : 'bg-indigo-600'"></span>
                        <span class="text-xs font-bold text-slate-900 truncate" x-text="toast.title"></span>
                        <span
                            x-show="toast.pr_type_label"
                            x-text="toast.pr_type_label"
                            class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0"
                            :class="toast.is_non_production_pr ? 'bg-amber-100 text-amber-900' : 'bg-indigo-50 text-indigo-700'"
                        ></span>
                    </div>
                    <button type="button" @click="dismissToast(toast.toastId)" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer shrink-0">✕</button>
                </div>
                <p class="mt-1 text-xs text-slate-600" x-text="toast.message"></p>
                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Oleh: <strong class="text-slate-600" x-text="toast.actor_name"></strong></span>
                    <span x-text="toast.time_label"></span>
                </div>
            </div>
        </template>
    </div>

    {{-- Indikator Loading Navigasi Atas --}}
    <div
        x-show="navigating"
        x-cloak
        class="fixed top-0 inset-x-0 z-50 h-1 bg-indigo-100 overflow-hidden"
    >
        <div class="h-full w-1/2 bg-indigo-600 animate-pulse"></div>
    </div>

    <div class="min-h-screen flex">
        {{-- Backdrop Mobile Sidebar --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            @click="sidebarOpen = false"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-30 bg-slate-950/55 backdrop-blur-md lg:hidden"
        ></div>

        {{-- Sidebar Dinamis --}}
        @include('partials.sidebar', [
            'activeRole' => $activeRole,
            'canSeeMenu' => $canSeeMenu,
        ])

        {{-- Wrapper Konten Utama --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Navigation Bar --}}
            <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden inline-flex items-center justify-center p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer"
                        aria-label="Buka menu navigasi"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="sidebarCollapsed = !sidebarCollapsed"
                        class="hidden lg:inline-flex items-center justify-center p-2 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer"
                        :title="sidebarCollapsed ? 'Perlebar sidebar' : 'Perkecil sidebar'"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/>
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-lg font-bold text-slate-900 truncate leading-snug">
                            @yield('page_title', 'Dashboard')
                        </h1>
                        <p class="text-xs text-slate-500 hidden sm:block truncate">
                            @yield('page_subtitle', 'Sistem Persediaan, Produksi & Kepabeanan Kawasan Berikat')
                        </p>
                    </div>
                </div>

                {{-- Status Sistem, Lonceng Notifikasi Approval & Profil User Login --}}
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <div class="hidden xl:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>WIB: {{ now()->format('d/m/Y H:i') }}</span>
                    </div>

                    <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                        Kawasan Berikat • PDF & Excel
                    </span>

                    {{-- Lonceng Notifikasi Approval Pojok Kanan Atas --}}
                    <div
                        x-show="notifEnabled"
                        x-cloak
                        @keydown.escape.window="bellOpen = false"
                        class="relative"
                    >
                        <button
                            type="button"
                            @click="bellOpen = !bellOpen; if (bellOpen) pollNotifications(false)"
                            class="relative inline-flex items-center justify-center p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200/80 transition cursor-pointer"
                            title="Notifikasi Approval"
                            aria-label="Notifikasi Approval"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>

                            <span
                                x-show="unreadCount > 0"
                                x-cloak
                                x-text="unreadCount > 99 ? '99+' : unreadCount"
                                class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white"
                            ></span>
                        </button>

                        <div
                            x-show="bellOpen"
                            x-cloak
                            @click.outside="bellOpen = false"
                            x-transition
                            class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white border border-slate-200 shadow-xl overflow-hidden z-40"
                        >
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/70">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-slate-900">Notifikasi Approval</span>
                                    <span
                                        x-show="unreadCount > 0"
                                        x-text="unreadCount + ' baru'"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700"
                                    ></span>
                                </div>

                                <div class="flex items-center gap-2 text-[11px]">
                                    <button
                                        type="button"
                                        @click="pollNotifications(false)"
                                        class="text-indigo-600 hover:underline font-medium cursor-pointer"
                                    >
                                        Segarkan
                                    </button>
                                    <button
                                        type="button"
                                        x-show="unreadCount > 0"
                                        @click="markNotificationsRead()"
                                        class="text-slate-500 hover:text-slate-800 cursor-pointer"
                                    >
                                        Tandai dibaca
                                    </button>
                                </div>
                            </div>

                            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                                <template x-if="notifications.length === 0">
                                    <div class="py-8 px-4 text-center text-xs text-slate-400">
                                        Belum ada notifikasi pengajuan atau perubahan approval.
                                    </div>
                                </template>

                                <template x-for="n in notifications" :key="n.id">
                                    <button
                                        type="button"
                                        @click="openNotificationItem(n)"
                                        class="w-full text-left px-4 py-3 hover:bg-slate-50 transition flex items-start gap-3 cursor-pointer"
                                        :class="!n.is_read ? (n.is_non_production_pr ? 'bg-amber-50/45' : 'bg-indigo-50/40') : ''"
                                    >
                                        <span class="mt-1.5 h-2.5 w-2.5 rounded-full shrink-0" :class="notifDotClass(n.event_type, n)"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="text-xs font-semibold text-slate-900 truncate" x-text="n.title"></span>
                                                    <span
                                                        x-show="n.pr_type_label"
                                                        x-text="n.pr_type_label"
                                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0"
                                                        :class="n.is_non_production_pr ? 'bg-amber-100 text-amber-900' : 'bg-indigo-50 text-indigo-700'"
                                                    ></span>
                                                </div>
                                                <span class="text-[10px] text-slate-400 shrink-0" x-text="n.time_label"></span>
                                            </div>
                                            <div class="text-[11px] font-mono font-semibold text-indigo-700" x-text="n.reference_code"></div>
                                            <p class="text-xs text-slate-600 line-clamp-2 mt-0.5" x-text="n.message"></p>
                                            <div class="text-[10px] text-slate-400 mt-1">
                                                Oleh: <span class="text-slate-600 font-medium" x-text="n.actor_name"></span>
                                            </div>
                                        </div>
                                    </button>
                                </template>
                            </div>

                            <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
                                <a
                                    href="{{ $approvalPrUrl }}"
                                    @click="bellOpen = false"
                                    class="text-xs font-semibold text-amber-700 hover:text-amber-900"
                                >
                                    PR (<span x-text="pendingPrCount"></span> · Non-Prod <span x-text="pendingNonProdPrCount"></span>)
                                </a>
                                <a
                                    href="{{ $approvalIndexUrl }}"
                                    @click="bellOpen = false"
                                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                                >
                                    Buka Approval Center →
                                </a>
                            </div>
                        </div>
                    </div>

                    @auth
                        @php
                            $displayName = $authUser->nama ?? $authUser->name ?? 'Pengguna';
                            $displayRole = $activeRole?->name ?? ($authUser->jabatan ?? $authUser->departemen ?? ($authUser->email ?? 'Operator'));
                            $initials = collect(explode(' ', trim($displayName)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                        @endphp

                        <div
                            x-data="{ profileOpen: false }"
                            @keydown.escape.window="profileOpen = false"
                            class="relative pl-2 sm:pl-3 border-l border-slate-200"
                        >
                            <button
                                type="button"
                                @click="profileOpen = !profileOpen"
                                class="flex items-center gap-2.5 text-left rounded-xl py-1 px-1.5 hover:bg-slate-100 transition cursor-pointer"
                            >
                                <div class="w-8 h-8 rounded-full bg-indigo-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $initials ?: 'KB' }}
                                </div>
                                <div class="hidden sm:block leading-tight max-w-[160px]">
                                    <div class="text-xs font-semibold text-slate-800 truncate">{{ $displayName }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ $displayRole }}</div>
                                </div>
                                <svg class="w-4 h-4 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div
                                x-show="profileOpen"
                                x-cloak
                                @click.outside="profileOpen = false"
                                x-transition
                                class="absolute right-0 mt-2 w-60 rounded-2xl bg-white border border-slate-200 shadow-lg py-2 z-40"
                            >
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <div class="text-xs font-semibold text-slate-900 truncate">{{ $displayName }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">
                                        {{ $authUser->username ? '@' . $authUser->username : ($authUser->email ?? '') }}
                                    </div>
                                    @if ($activeRole)
                                        <div class="mt-1 inline-block text-[10px] font-semibold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700">
                                            {{ $activeRole->code }}
                                        </div>
                                    @endif
                                    @if (!empty($authUser->departemen))
                                        <div class="mt-1 inline-block text-[10px] font-medium px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">
                                            {{ $authUser->departemen }}
                                        </div>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('logout') }}" class="px-2 pt-1.5">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                    >
                                        <span>Keluar dari Sesi</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endauth
                </div>
            </header>

            @hasSection('breadcrumb')
                <div class="bg-white border-b border-slate-200/80 px-4 sm:px-6 py-2 text-xs text-slate-500">
                    @yield('breadcrumb')
                </div>
            @endif

            <div class="px-4 sm:px-6 pt-4 space-y-2.5 empty:hidden">
                @if (session('success'))
                    <div
                        x-show="showSuccessAlert"
                        x-transition.opacity
                        class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-start justify-between gap-3"
                    >
                        <div class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button
                            type="button"
                            @click="showSuccessAlert = false"
                            class="text-emerald-700 hover:text-emerald-900 text-xs font-semibold cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>
                @endif

                @if (session('error'))
                    <div
                        x-show="showErrorAlert"
                        x-transition.opacity
                        class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 flex items-start justify-between gap-3"
                    >
                        <div class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button
                            type="button"
                            @click="showErrorAlert = false"
                            class="text-rose-700 hover:text-rose-900 text-xs font-semibold cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>
                @endif
            </div>

            <main class="flex-1 p-4 sm:p-6">
                @yield('content')
            </main>

            <footer class="bg-white border-t border-slate-200 px-4 sm:px-6 py-3 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
                <div>IT Inventory Kawasan Berikat • Laravel 13, Blade & Alpine.js</div>
                <div>Audit Trail, Dokumen Pabean & Pelaporan PDF / Excel</div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>