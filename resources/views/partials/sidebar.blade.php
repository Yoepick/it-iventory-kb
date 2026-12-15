@php
    $resolveCanSeeMenu = $canSeeMenu ?? null;

    if (! is_callable($resolveCanSeeMenu)) {
        $sidebarUser = auth()->user();
        $sidebarRole = null;

        if ($sidebarUser) {
            if (method_exists($sidebarUser, 'effectiveRole')) {
                $sidebarRole = $sidebarUser->effectiveRole();
            } elseif (! empty($sidebarUser->role_id)) {
                $sidebarRole = \App\Models\Role::with('permissions')->find($sidebarUser->role_id);
            } elseif (isset($sidebarUser->role) && $sidebarUser->role instanceof \App\Models\Role) {
                $sidebarRole = $sidebarUser->role->loadMissing('permissions');
            }
        }

        $resolveCanSeeMenu = static function (?string $menuKey) use ($sidebarRole): bool {
            if (! $menuKey) {
                return true;
            }
            if (! $sidebarRole || ! $sidebarRole->is_active) {
                return false;
            }
            if ($sidebarRole->code === 'ROLE-SUPERADMIN') {
                return true;
            }

            return $sidebarRole->canAccessMenu($menuKey, 'view');
        };
    }

    $serverPendingSo = \Illuminate\Support\Facades\Schema::hasTable('sales_orders')
        ? \App\Models\SalesOrder::where('status', 'pending_approval')->count()
        : 0;

    $serverPendingPr = \Illuminate\Support\Facades\Schema::hasTable('purchase_requisitions')
        ? \App\Models\PurchaseRequisition::where('status', 'pending_approval')->count()
        : 0;

    $serverUnreadNotif = \Illuminate\Support\Facades\Schema::hasTable('approval_notifications')
        ? \App\Models\ApprovalNotification::where('is_read', false)->count()
        : 0;

    $fallbackApprovalCount = (int) max($serverPendingSo + $serverPendingPr, $serverUnreadNotif);
    $fallbackPrCount = (int) $serverPendingPr;

    $menuGroups = [
        [
            'key' => 'master',
            'label' => 'Master Data',
            'active' => request()->routeIs('master.*'),
            'items' => [
                ['menu_key' => 'customers', 'label' => 'Master Pelanggan', 'route' => 'master.customers.index', 'badge' => 'Buyer'],
                ['menu_key' => 'suppliers', 'label' => 'Master Supplier', 'route' => 'master.suppliers.index', 'badge' => 'Vendor'],
                ['menu_key' => 'raw_materials', 'label' => 'Master Bahan Baku', 'route' => 'master.raw-materials.index', 'badge' => 'RM'],
                ['menu_key' => 'semi_finished', 'label' => 'Master Barang Setengah Jadi', 'route' => 'master.semi-finished.index', 'badge' => 'SFG'],
                ['menu_key' => 'finished_goods', 'label' => 'Master Barang Jadi', 'route' => 'master.finished-goods.index', 'badge' => 'FG'],
                ['menu_key' => 'employees', 'label' => 'Master Karyawan', 'route' => 'master.employees.index', 'badge' => 'HR'],
                ['menu_key' => 'warehouses', 'label' => 'Master Gudang & Zona', 'route' => 'master.warehouses.index', 'badge' => null],
                ['menu_key' => 'units_currencies', 'label' => 'Master Satuan & Mata Uang', 'route' => 'master.units-currencies.index', 'badge' => null],
                ['menu_key' => 'customs_codes', 'label' => 'Master HS Code & Jenis BC', 'route' => 'master.customs-codes.index', 'badge' => 'BC'],
                ['menu_key' => 'bom', 'label' => 'Master BOM', 'route' => 'master.bom.index', 'badge' => 'BOM'],
                ['menu_key' => 'departments', 'label' => 'Master Departemen & Jabatan', 'route' => 'master.departments.index', 'badge' => null],
                ['menu_key' => 'roles', 'label' => 'Master Role & Akses', 'route' => 'master.roles.index', 'badge' => null],
                ['menu_key' => 'non_production_items', 'label' => 'Master Barang Non-Produksi', 'route' => 'master.non-production-items.index', 'badge' => null],
                ['menu_key' => 'production_lines', 'label' => 'Master Lini Produksi', 'route' => 'master.production-lines.index', 'badge' => null],
            ],
        ],
        [
            'key' => 'transaksi',
            'label' => 'SO, PO & Dokumen BC',
            'active' => request()->routeIs('transaksi.*'),
            'items' => [
                ['menu_key' => 'sales_orders', 'label' => 'Sales Order (SO)', 'route' => 'transaksi.sales-orders.index', 'badge' => 'SO'],
                ['menu_key' => 'purchase_orders', 'label' => 'Purchase Order (PO)', 'route' => 'transaksi.purchase-orders.index', 'badge' => 'PO'],
                ['menu_key' => 'approval_center', 'label' => 'Approval Center', 'route' => 'transaksi.approval.index', 'badge' => 'APP', 'is_approval' => true],
                ['menu_key' => 'work_orders', 'label' => 'Work Order (SPK)', 'route' => 'transaksi.work-orders.index', 'badge' => 'WO'],
                ['menu_key' => 'purchase_requisitions', 'label' => 'Purchase Requisition (PR)', 'route' => 'transaksi.purchase-requisitions.index', 'badge' => 'PR', 'is_pr' => true],
                ['menu_key' => 'grn', 'label' => 'Penerimaan (GRN)', 'route' => 'transaksi.grn.index', 'badge' => 'IN'],
                ['menu_key' => 'do', 'label' => 'Pengeluaran (DO)', 'route' => 'transaksi.do.index', 'badge' => 'OUT'],
            ],
        ],
        [
            'key' => 'produksi',
            'label' => 'Produksi & Gudang',
            'active' => request()->routeIs('produksi.*'),
            'items' => [
                ['menu_key' => 'produksi_sfg', 'label' => 'Produksi Setengah Jadi', 'route' => 'produksi.sfg.index', 'badge' => 'SFG'],
                ['menu_key' => 'produksi_fg', 'label' => 'Produksi Barang Jadi', 'route' => 'produksi.fg.index', 'badge' => 'FG'],
                ['menu_key' => 'stock_opname', 'label' => 'Stock Opname & Scrap', 'route' => 'produksi.opname.index', 'badge' => null],
            ],
        ],
        [
            'key' => 'laporan',
            'label' => 'Laporan & Audit',
            'active' => request()->routeIs('laporan.*'),
            'items' => [
                ['menu_key' => 'stock_ledger', 'label' => 'Stock Ledger', 'route' => 'laporan.ledger.index', 'badge' => null],
                ['menu_key' => 'laporan_tpb', 'label' => 'Laporan Kawasan Berikat', 'route' => 'laporan.tpb.index', 'badge' => 'PDF/XLS'],
            ],
        ],
    ];
@endphp

<aside
    :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        sidebarCollapsed ? 'lg:w-20' : 'lg:w-72'
    ]"
    class="fixed lg:static inset-y-0 left-0 z-40 w-72 bg-slate-900 text-slate-200 flex flex-col transition-all duration-200 shrink-0"
>
    <div class="h-16 px-4 flex items-center justify-between border-b border-slate-800">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-indigo-500 text-white font-bold flex items-center justify-center shrink-0">
                KB
            </div>
            <div x-show="!sidebarCollapsed" class="truncate">
                <div class="text-sm font-bold text-white truncate">IT INVENTORY KB</div>
                <div class="text-[11px] text-slate-400 truncate">Laravel 13 • TPB</div>
            </div>
        </a>

        <button
            type="button"
            @click="sidebarOpen = false"
            class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 cursor-pointer"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-2">
        <a
            href="{{ route('dashboard') }}"
            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
        >
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
        </a>

        @foreach ($menuGroups as $group)
            @php
                $groupKey = $group['key'];
                $visibleItems = collect($group['items'])
                    ->filter(fn ($item) => $resolveCanSeeMenu($item['menu_key'] ?? null))
                    ->values();
            @endphp

            @if ($visibleItems->isNotEmpty())
                <div class="pt-1">
                    <button
                        type="button"
                        @click="openGroups['{{ $groupKey }}'] = !openGroups['{{ $groupKey }}']"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold uppercase tracking-wider transition cursor-pointer {{ $group['active'] ? 'text-indigo-300 bg-slate-800/70' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }}"
                    >
                        <span x-show="!sidebarCollapsed" class="truncate">{{ $group['label'] }}</span>
                        <svg
                            x-show="!sidebarCollapsed"
                            :class="openGroups['{{ $groupKey }}'] ? 'rotate-180' : ''"
                            class="w-4 h-4 transition-transform shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div
                        x-show="openGroups['{{ $groupKey }}'] && !sidebarCollapsed"
                        x-cloak
                        class="mt-1 space-y-1 pl-2"
                    >
                        @foreach ($visibleItems as $item)
                            @php
                                $pattern = str_replace('.index', '.*', $item['route']);
                                $isActive = request()->routeIs($item['route']) || request()->routeIs($pattern);
                                $href = \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : '#';
                                $isApprovalItem = ! empty($item['is_approval']);
                                $isPrItem = ! empty($item['is_pr']);
                            @endphp
                            <a
                                href="{{ $href }}"
                                class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm transition {{ $isActive ? 'bg-indigo-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                            >
                                <span class="truncate">{{ $item['label'] }}</span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    @if ($isApprovalItem)
                                        <span
                                            x-show="Math.max((Number(pendingSoCount || 0) + Number(pendingPrCount || 0)), Number(unreadCount || 0), {{ $fallbackApprovalCount }}) > 0"
                                            x-cloak
                                            x-text="Math.max((Number(pendingSoCount || 0) + Number(pendingPrCount || 0)), Number(unreadCount || 0), {{ $fallbackApprovalCount }}) > 99 ? '99+' : Math.max((Number(pendingSoCount || 0) + Number(pendingPrCount || 0)), Number(unreadCount || 0), {{ $fallbackApprovalCount }})"
                                            title="Antrean & Notifikasi Approval Center"
                                            class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white"
                                        ></span>
                                    @endif

                                    @if ($isPrItem)
                                        <span
                                            x-show="Math.max(Number(pendingPrCount || 0), {{ $fallbackPrCount }}) > 0"
                                            x-cloak
                                            x-text="Math.max(Number(pendingPrCount || 0), {{ $fallbackPrCount }}) > 99 ? '99+' : Math.max(Number(pendingPrCount || 0), {{ $fallbackPrCount }})"
                                            title="Purchase Requisition menunggu approval"
                                            class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-slate-950"
                                        ></span>
                                    @endif

                                    @if (!empty($item['badge']))
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div x-show="!sidebarCollapsed" class="p-3 border-t border-slate-800 text-[11px] text-slate-400">
        <div>Kawasan Berikat • Mode Dev</div>
        <div class="text-slate-500">DomPDF + Maatwebsite Excel</div>
    </div>
</aside>