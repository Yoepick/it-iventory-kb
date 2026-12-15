@extends('layouts.app')

@section('title', 'Purchase Requisition (Purchasing)')
@section('page_title', 'Purchase Requisition — Department Purchasing')
@section('page_subtitle', 'Pengajuan PR Produksi (BOM SO Locked) & PR Non-Produksi (Master) yang diproses melalui Approval Center')

@section('content')
@php
    $defaultUnit = optional($units->first())->code ?? 'PCS';
    $todayDate = now()->toDateString();
    $nonProdPendingCount = $requisitions->getCollection()->where('pr_type', 'non_production')->where('status', 'pending_approval')->count();
@endphp

<div
    x-data="{
        lockedOrders: @js($lockedSalesOrders),
        nonProdMaster: @js($nonProductionItems),
        departments: @js($departments),
        categories: @js($expenseCategories),
        defaultUnit: @js($defaultUnit),
        explodeBaseUrl: '{{ url('/transaksi/purchase-requisitions/explode-so') }}',
        notifHidden: localStorage.getItem('pr_form_notif_hidden') === 'true',
        modalOpen: false,
        loadingBom: false,
        form: {
            pr_number: @js($nextPrNumber),
            pr_type: 'production',
            sales_order_id: @js($lockedSalesOrders->first() ? (string) $lockedSalesOrders->first()['id'] : ''),
            department_code: 'IT',
            expense_category: 'IT_HARDWARE',
            priority: 'normal',
            pr_date: '{{ $todayDate }}',
            required_date: '',
            warehouse_id: '',
            bc_doc_code: '',
            currency: 'IDR',
            notes: '',
            items: [],
        },
        setNotifHidden(val) {
            this.notifHidden = Boolean(val);
            try {
                localStorage.setItem('pr_form_notif_hidden', this.notifHidden ? 'true' : 'false');
            } catch (_) {}
        },
        filteredCategories() {
            if (this.form.pr_type !== 'non_production') return this.categories;
            const matched = this.categories.filter(c => c.dept === this.form.department_code);
            return matched.length ? matched : this.categories;
        },
        filteredMasterItems() {
            if (!Array.isArray(this.nonProdMaster)) return [];
            const matched = this.nonProdMaster.filter(m =>
                !m.department_code || m.department_code === this.form.department_code
            );
            return matched.length ? matched : this.nonProdMaster;
        },
        applyMasterToRow(row, master) {
            if (!master) {
                row.non_production_item_id = '';
                row.item_sku = '';
                row.item_name = '';
                row.spec_detail = '';
                row.unit = this.defaultUnit;
                row.estimated_unit_price = 0;
                return;
            }
            row.non_production_item_id = String(master.id);
            row.item_sku = master.sku || '';
            row.item_name = master.name || '';
            row.spec_detail = master.spec_detail || '';
            if (master.unit) row.unit = master.unit;
            row.estimated_unit_price = Number(master.estimated_unit_price || 0);
            if (master.expense_category && this.filteredCategories().some(c => c.code === master.expense_category)) {
                this.form.expense_category = master.expense_category;
            }
        },
        onMasterItemSelect(idx, masterId) {
            const row = this.form.items[idx];
            if (!row) return;
            if (!masterId) {
                this.applyMasterToRow(row, null);
                return;
            }
            const found = this.nonProdMaster.find(m => String(m.id) === String(masterId));
            this.applyMasterToRow(row, found || null);
        },
        onDepartmentChange() {
            const list = this.filteredCategories();
            if (list.length > 0) {
                this.form.expense_category = list[0].code;
            }
            if (this.form.pr_type === 'non_production') {
                const firstMaster = this.filteredMasterItems()[0] || null;
                this.form.items = [this.emptyNonProdItem(firstMaster)];
            }
        },
        onPrTypeChange() {
            if (this.form.pr_type === 'production') {
                this.form.currency = 'USD';
                if (this.form.sales_order_id) {
                    this.loadBomFromLockedSo(this.form.sales_order_id);
                } else {
                    this.form.items = [this.emptyItem()];
                }
            } else {
                this.form.sales_order_id = '';
                this.form.bc_doc_code = '';
                this.form.currency = 'IDR';
                this.form.department_code = 'IT';
                const catList = this.filteredCategories();
                this.form.expense_category = catList.length ? catList[0].code : 'IT_HARDWARE';
                const firstMaster = this.filteredMasterItems()[0] || null;
                this.form.items = [this.emptyNonProdItem(firstMaster)];
            }
        },
        async loadBomFromLockedSo(soId) {
            if (!soId) return;
            this.loadingBom = true;
            try {
                const res = await fetch(`${this.explodeBaseUrl}/${soId}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) {
                    if (!this.form.items.length) this.form.items = [this.emptyItem()];
                    return;
                }
                const data = await res.json();
                if (data.sales_order) {
                    this.form.bc_doc_code = data.sales_order.bc_doc_code || '';
                    this.form.currency = data.sales_order.currency || 'USD';
                    this.form.warehouse_id = data.sales_order.warehouse_id ? String(data.sales_order.warehouse_id) : '';
                    if (data.sales_order.delivery_date && !this.form.required_date) {
                        this.form.required_date = data.sales_order.delivery_date;
                    }
                }
                this.form.items = Array.isArray(data.items) && data.items.length > 0
                    ? data.items
                    : [this.emptyItem()];
            } catch (_) {
                if (!this.form.items.length) this.form.items = [this.emptyItem()];
            } finally {
                this.loadingBom = false;
            }
        },
        emptyNonProdItem(master = null) {
            return {
                non_production_item_id: master ? String(master.id) : '',
                item_sku: master ? (master.sku || '') : '',
                item_name: master ? (master.name || '') : '',
                spec_detail: master ? (master.spec_detail || '') : '',
                unit: master && master.unit ? master.unit : this.defaultUnit,
                bom_qty_per_so: 0,
                scrap_factor_pct: 0,
                suggested_qty: 1,
                qty_requested: 1,
                estimated_unit_price: master ? Number(master.estimated_unit_price || 0) : 0,
                required_date: this.form.required_date || '',
                remarks: '',
            };
        },
        emptyItem() {
            if (this.form.pr_type === 'non_production') {
                return this.emptyNonProdItem(this.filteredMasterItems()[0] || null);
            }
            return {
                non_production_item_id: '',
                item_sku: '',
                item_name: '',
                spec_detail: '',
                unit: this.defaultUnit,
                bom_qty_per_so: 0,
                scrap_factor_pct: 0,
                suggested_qty: 1,
                qty_requested: 1,
                estimated_unit_price: 0,
                required_date: this.form.required_date || '',
                remarks: '',
            };
        },
        addItem() {
            this.form.items.push(this.emptyItem());
        },
        removeItem(idx) {
            if (this.form.items.length > 1) {
                this.form.items.splice(idx, 1);
            }
        },
        lineTotal(row) {
            const q = parseFloat(row.qty_requested) || 0;
            const p = parseFloat(row.estimated_unit_price) || 0;
            return (q * p).toFixed(2);
        },
        grandTotal() {
            return this.form.items.reduce((sum, r) => sum + ((parseFloat(r.qty_requested) || 0) * (parseFloat(r.estimated_unit_price) || 0)), 0).toFixed(2);
        },
        async openCreate(type = 'production') {
            this.form.pr_type = type;
            this.form.pr_number = @js($nextPrNumber);
            this.form.priority = 'normal';
            this.form.notes = '';
            this.form.items = [this.emptyItem()];
            this.modalOpen = true;

            if (type === 'production') {
                const firstLocked = this.lockedOrders.length ? String(this.lockedOrders[0].id) : '';
                this.form.sales_order_id = firstLocked;
                this.form.currency = 'USD';
                if (firstLocked) {
                    await this.loadBomFromLockedSo(firstLocked);
                }
            } else {
                this.onPrTypeChange();
            }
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
    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Panel Notifikasi PR (Produksi & Non-Produksi) --}}
    @if (!empty($notifications['items']) && $notifications['items']->count() > 0)
        <div
            x-show="notifHidden"
            x-cloak
            class="bg-white rounded-2xl border border-slate-200 px-4 py-3 flex flex-wrap items-center justify-between gap-3"
        >
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <span class="inline-block w-2 h-2 rounded-full bg-indigo-500"></span>
                <span>Notifikasi Purchase Requisition disembunyikan.</span>
                @if (($notifications['unread_count'] ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">
                        {{ $notifications['unread_count'] }} Baru
                    </span>
                @endif
                @if ($nonProdPendingCount > 0)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                        {{ $nonProdPendingCount }} PR Non-Produksi Menunggu
                    </span>
                @endif
            </div>

            <button
                type="button"
                @click="setNotifHidden(false)"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer transition"
            >
                Tampilkan Notifikasi
            </button>
        </div>

        <div
            x-show="!notifHidden"
            x-transition.opacity
            class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-800">Notifikasi Purchase Requisition</span>
                    @if (($notifications['unread_count'] ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">
                            {{ $notifications['unread_count'] }} Baru
                        </span>
                    @endif
                    @if ($nonProdPendingCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                            {{ $nonProdPendingCount }} PR Non-Produksi Menunggu
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if (($notifications['unread_count'] ?? 0) > 0)
                        <form method="POST" action="{{ route('transaksi.purchase-requisitions.notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                Tandai semua dibaca
                            </button>
                        </form>
                    @endif

                    <button
                        type="button"
                        @click="setNotifHidden(true)"
                        class="px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer transition"
                        title="Sembunyikan Notifikasi Purchase Requisition"
                    >
                        Sembunyikan
                    </button>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($notifications['items'] as $notif)
                    @php
                        $refCode = (string) ($notif->reference_code ?? '');
                        $matchedPr = $requisitions->getCollection()->firstWhere('pr_number', $refCode);
                        $notifPrType = $matchedPr?->pr_type;
                        if (! $notifPrType) {
                            $haystack = strtolower((string) ($notif->title ?? '') . ' ' . (string) ($notif->message ?? ''));
                            $notifPrType = str_contains($haystack, 'non-produksi') || str_contains($haystack, 'non_production')
                                ? 'non_production'
                                : (str_contains($haystack, 'produksi') || str_contains($haystack, 'so:') ? 'production' : null);
                        }
                    @endphp
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-lg {{ $notif->is_read ? 'opacity-65' : ($notifPrType === 'non_production' ? 'bg-amber-50/40 px-2.5' : 'bg-indigo-50/25 px-2.5') }}">
                        <div class="space-y-0.5 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-block w-2 h-2 rounded-full {{ $notif->event_type === 'approved' ? 'bg-emerald-500' : ($notif->event_type === 'rejected' ? 'bg-rose-500' : ($notifPrType === 'non_production' ? 'bg-amber-500' : 'bg-indigo-500')) }}"></span>
                                <span class="font-semibold text-slate-900">{{ $notif->title }}</span>

                                @if ($notifPrType === 'non_production')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                                        Non-Produksi
                                    </span>
                                @elseif ($notifPrType === 'production')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Produksi
                                    </span>
                                @endif

                                <span class="text-[11px] text-slate-400">
                                    · oleh {{ $notif->actor_name }}
                                    @if ($notif->created_at)
                                        ({{ $notif->created_at->format('d/m/Y H:i') }})
                                    @endif
                                </span>
                            </div>
                            <div class="text-slate-600 pl-4">{{ $notif->message }}</div>
                        </div>
                        <div class="flex items-center gap-2 pl-4 sm:pl-0 shrink-0">
                            @if (! $notif->is_read)
                                <form method="POST" action="{{ route('transaksi.purchase-requisitions.notifications.read', $notif->id) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-medium border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer">
                                        Tandai Dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div :class="modalOpen ? 'blur-md pointer-events-none select-none transition duration-200' : 'transition duration-200'" class="space-y-6">
        {{-- KPI Ringkasan PR --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Total PR</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total_pr'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">PR Produksi (BOM SO)</div>
                <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['production_pr'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">PR Non-Produksi</div>
                <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['non_production_pr'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Di Approval Center</div>
                <div class="mt-1 text-2xl font-bold text-sky-600">{{ $summary['pending_pr'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Disetujui (WO Synced)</div>
                <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['approved_pr'] }}</div>
            </div>
        </div>

        {{-- Toolbar & Filter --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Daftar Purchase Requisition (PR)</h2>
                    <p class="text-xs text-slate-500">
                        Pengajuan PR dikirim ke <strong class="text-sky-700">Approval Center</strong> untuk persetujuan atasan; setelah disetujui, status kebutuhan material <strong class="text-emerald-700">Work Order</strong> otomatis berubah menjadi <code class="font-mono">pr_approved</code>.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('transaksi.approval.index', ['doc' => 'pr']) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-sky-300 bg-sky-50 text-sky-800 hover:bg-sky-100">
                        Buka Approval Center (PR)
                    </a>
                    @if (!empty($perms['create']))
                        <button type="button" @click="openCreate('production')" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">
                            + PR Produksi (BOM SO Locked)
                        </button>
                        <button type="button" @click="openCreate('non_production')" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-amber-600 text-white hover:bg-amber-700 cursor-pointer">
                            + PR Non-Produksi (Master)
                        </button>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('transaksi.purchase-requisitions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari No. PR, No. SO, SKU, Item..." class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                <select name="pr_type" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    <option value="">Semua Tipe PR</option>
                    <option value="production" @selected($filters['pr_type'] === 'production')>Produksi (BOM SO Locked)</option>
                    <option value="non_production" @selected($filters['pr_type'] === 'non_production')>Non-Produksi (Master)</option>
                </select>
                <select name="department_code" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    <option value="">Semua Departemen</option>
                    <option value="PPIC_PROD" @selected($filters['department_code'] === 'PPIC_PROD')>PPIC_PROD</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d['code'] }}" @selected($filters['department_code'] === $d['code'])>{{ $d['code'] }} — {{ $d['name'] }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    <option value="">Semua Status</option>
                    <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                    <option value="pending_approval" @selected($filters['status'] === 'pending_approval')>Menunggu di Approval Center</option>
                    <option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option>
                    <option value="converted_to_po" @selected($filters['status'] === 'converted_to_po')>Sudah Jadi PO</option>
                </select>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 cursor-pointer">Filter</button>
                    <a href="{{ route('transaksi.purchase-requisitions.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50">Reset</a>
                </div>
            </form>
        </div>

        {{-- Tabel PR --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="py-3 px-4">No. PR & Tipe</th>
                            <th class="py-3 px-4">Acuan SO / Dept & BC</th>
                            <th class="py-3 px-4">Rincian Item & Spesifikasi</th>
                            <th class="py-3 px-4">Estimasi Nilai</th>
                            <th class="py-3 px-4">Status & Jejak Approval Center</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($requisitions as $pr)
                            <tr class="align-top hover:bg-slate-50/70">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $pr->pr_number }}</div>
                                    <span class="mt-1 inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $pr->pr_type === 'production' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ $pr->pr_type_label }}
                                    </span>
                                    <div class="mt-1 text-[11px] text-slate-400">Tgl: {{ optional($pr->pr_date)->format('d/m/Y') }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    @if ($pr->pr_type === 'production')
                                        <div class="font-mono font-semibold text-indigo-700">SO Locked: {{ $pr->so_number_snapshot ?? '-' }}</div>
                                    @else
                                        <div class="font-semibold text-slate-900">Dept: {{ $pr->department_code }} ({{ $pr->expense_category }})</div>
                                        <div class="text-[11px] text-slate-500">Prioritas: {{ strtoupper($pr->priority) }}</div>
                                    @endif
                                    @if ($pr->bc_doc_code)
                                        <div class="mt-0.5 font-mono text-[11px] text-amber-700">BC: {{ $pr->bc_doc_code }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <ul class="space-y-1">
                                        @foreach ($pr->items as $it)
                                            <li class="text-slate-700">
                                                @if ($it->item_sku)
                                                    <span class="font-mono font-semibold text-slate-900">{{ $it->item_sku }}</span>
                                                @endif
                                                <span>{{ $it->item_name }}</span>
                                                <strong class="text-indigo-700">
                                                    — {{ rtrim(rtrim(number_format((float) $it->qty_requested, 4, '.', ','), '0'), '.') ?: '0' }} {{ $it->unit }}
                                                </strong>
                                                @if ($it->spec_detail)
                                                    <span class="text-[11px] text-slate-500">({{ $it->spec_detail }})</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap font-mono text-xs font-semibold text-slate-800">
                                    {{ $pr->currency }} {{ number_format((float) $pr->estimated_total, 2, '.', ',') }}
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    @if ($pr->status === 'approved')
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Disetujui
                                        </span>
                                        @if ($pr->pr_type === 'production')
                                            <div class="mt-1 text-[11px] font-medium text-emerald-700">WO Material: PR Approved</div>
                                        @endif
                                    @elseif ($pr->status === 'pending_approval')
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            Menunggu di Approval Center
                                        </span>
                                    @else
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $pr->status_label }}
                                        </span>
                                    @endif

                                    <div class="mt-1.5 space-y-0.5 text-[11px] text-slate-500">
                                        <div>
                                            Diajukan:
                                            @if ($pr->submitted_at)
                                                <span class="text-slate-700 font-medium">{{ $pr->submittedBy?->nama ?? 'Diajukan' }} ({{ $pr->submitted_at->format('d/m H:i') }})</span>
                                            @else
                                                <span class="text-slate-400">Draft</span>
                                            @endif
                                        </div>
                                        <div>
                                            Approval Center:
                                            @if ($pr->approved_at)
                                                <span class="text-emerald-700 font-medium">✓ {{ $pr->approvedBy?->nama ?? 'Approved' }} ({{ $pr->approved_at->format('d/m H:i') }})</span>
                                            @elseif ($pr->status === 'pending_approval')
                                                <span class="text-sky-700 font-medium">Dalam antrean Approval Center</span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </div>
                                        @if ($pr->rejection_reason)
                                            <div class="text-rose-600">Catatan Revisi: {{ $pr->rejection_reason }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap text-xs">
                                    @if ($pr->status === 'draft' && (!empty($perms['create']) || !empty($perms['update'])))
                                        <form method="POST" action="{{ route('transaksi.purchase-requisitions.submit', $pr) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">
                                                Kirim ke Approval Center
                                            </button>
                                        </form>
                                    @elseif ($pr->status === 'pending_approval')
                                        <a href="{{ route('transaksi.approval.index', ['doc' => 'pr']) }}" class="inline-flex px-2.5 py-1 rounded-lg font-semibold border border-sky-300 bg-sky-50 text-sky-800 hover:bg-sky-100">
                                            Proses di Approval Center
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-4 text-center text-sm text-slate-500">
                                    Belum ada Purchase Requisition. Klik tombol <strong>+ PR Produksi</strong> atau <strong>+ PR Non-Produksi</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($requisitions->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                    {{ $requisitions->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Buat PR Dinamis --}}
    <div
        x-show="modalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-md flex items-center justify-center p-4"
    >
        <div @click.outside="modalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-5xl shadow-xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                <h3 class="text-base font-semibold text-slate-900">Buat Pengajuan Purchase Requisition (PR)</h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('transaksi.purchase-requisitions.store') }}" class="p-6 space-y-5 overflow-y-auto">
                @csrf

                <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <div class="text-xs font-semibold text-slate-800">Tipe Purchase Requisition</div>
                        <div class="text-[11px] text-slate-500">Pilih PR Produksi (BOM dari SO Locked) atau PR Non-Produksi (dari Master Barang Non-Produksi).</div>
                    </div>
                    <div class="inline-flex rounded-xl border border-slate-300 bg-white p-1 text-xs font-semibold">
                        <button type="button" @click="form.pr_type = 'production'; onPrTypeChange()" :class="form.pr_type === 'production' ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-slate-50'" class="px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                            Produksi (BOM SO Locked)
                        </button>
                        <button type="button" @click="form.pr_type = 'non_production'; onPrTypeChange()" :class="form.pr_type === 'non_production' ? 'bg-amber-600 text-white' : 'text-slate-700 hover:bg-slate-50'" class="px-3.5 py-1.5 rounded-lg transition cursor-pointer">
                            Non-Produksi (Master)
                        </button>
                    </div>
                    <input type="hidden" name="pr_type" :value="form.pr_type">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nomor PR</label>
                        <input type="text" name="pr_number" x-model="form.pr_number" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal PR *</label>
                        <input type="date" name="pr_date" x-model="form.pr_date" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Dibutuhkan</label>
                        <input type="date" name="required_date" x-model="form.required_date" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Prioritas *</label>
                        <select name="priority" x-model="form.priority" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm">
                            <option value="normal">Normal</option>
                            <option value="urgent">Urgent</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                </div>

                <template x-if="form.pr_type === 'production'">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl border border-indigo-200/80 bg-indigo-50/30">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-indigo-900 mb-1">Sales Order Terkunci (Locked) *</label>
                            <select name="sales_order_id" x-model="form.sales_order_id" @change="loadBomFromLockedSo(form.sales_order_id)" class="w-full rounded-xl border border-indigo-300 bg-white px-3.5 py-2 text-sm text-slate-800">
                                <option value="">-- Pilih SO Locked --</option>
                                <template x-for="so in lockedOrders" :key="so.id">
                                    <option :value="String(so.id)" x-text="so.so_number + ' — ' + so.customer_name + ' (BC: ' + (so.bc_doc_code || '-') + ')'"></option>
                                </template>
                            </select>
                            <div x-show="loadingBom" class="mt-1 text-[11px] text-indigo-700 font-medium">Menghitung kebutuhan komponen BOM...</div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Dokumen BC</label>
                            <select name="bc_doc_code" x-model="form.bc_doc_code" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                                <option value="">-- Opsional --</option>
                                @foreach ($bcDocs as $bc)
                                    <option value="{{ $bc->code }}">{{ $bc->code }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </template>

                <template x-if="form.pr_type === 'non_production'">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl border border-amber-200/80 bg-amber-50/30">
                        <div>
                            <label class="block text-xs font-semibold text-amber-950 mb-1">Departemen Pengaju *</label>
                            <select name="department_code" x-model="form.department_code" @change="onDepartmentChange()" class="w-full rounded-xl border border-amber-300 bg-white px-3.5 py-2 text-sm text-slate-800">
                                <template x-for="d in departments" :key="d.code">
                                    <option :value="d.code" x-text="d.code + ' — ' + d.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-amber-950 mb-1">Kategori Pengadaan *</label>
                            <select name="expense_category" x-model="form.expense_category" class="w-full rounded-xl border border-amber-300 bg-white px-3.5 py-2 text-sm text-slate-800">
                                <template x-for="c in filteredCategories()" :key="c.code">
                                    <option :value="c.code" x-text="c.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Dokumen BC (Jika TPB)</label>
                            <select name="bc_doc_code" x-model="form.bc_doc_code" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                                <option value="">-- Tidak Ada / Non-BC --</option>
                                @foreach ($bcDocs as $bc)
                                    <option value="{{ $bc->code }}">{{ $bc->code }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </template>

                <div class="space-y-3 pt-2 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Daftar Item Purchase Requisition</h4>
                        <button type="button" @click="addItem()" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 cursor-pointer">
                            + Tambah Baris Item
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(row, idx) in form.items" :key="idx">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/40 items-end">
                                <input type="hidden" :name="`items[${idx}][non_production_item_id]`" :value="row.non_production_item_id ?? ''">
                                <input type="hidden" :name="`items[${idx}][sales_order_item_id]`" :value="row.sales_order_item_id ?? ''">
                                <input type="hidden" :name="`items[${idx}][source_fg_sku]`" :value="row.source_fg_sku ?? ''">
                                <input type="hidden" :name="`items[${idx}][bom_header_id]`" :value="row.bom_header_id ?? ''">
                                <input type="hidden" :name="`items[${idx}][bom_code]`" :value="row.bom_code ?? ''">
                                <input type="hidden" :name="`items[${idx}][bom_qty_per_so]`" :value="row.bom_qty_per_so ?? 0">
                                <input type="hidden" :name="`items[${idx}][scrap_factor_pct]`" :value="row.scrap_factor_pct ?? 0">
                                <input type="hidden" :name="`items[${idx}][suggested_qty]`" :value="row.suggested_qty ?? row.qty_requested">

                                <template x-if="form.pr_type === 'non_production'">
                                    <div class="md:col-span-12">
                                        <label class="block text-[11px] font-semibold text-amber-900 mb-1">Master Barang Non-Produksi</label>
                                        <select
                                            x-model="row.non_production_item_id"
                                            @change="onMasterItemSelect(idx, $event.target.value)"
                                            class="w-full rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                        >
                                            <option value="">-- Pilih dari Master Barang Non-Produksi --</option>
                                            <template x-for="m in filteredMasterItems()" :key="m.id">
                                                <option
                                                    :value="String(m.id)"
                                                    x-text="m.sku + ' — ' + m.name + (m.spec_detail ? ' (' + m.spec_detail + ')' : '') + ' [' + m.unit + ']'"
                                                ></option>
                                            </template>
                                        </select>
                                    </div>
                                </template>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Kode / SKU</label>
                                    <input type="text" :name="`items[${idx}][item_sku]`" x-model="row.item_sku" :readonly="form.pr_type === 'non_production' && Boolean(row.non_production_item_id)" :class="(form.pr_type === 'non_production' && Boolean(row.non_production_item_id)) ? 'bg-slate-100 text-slate-600' : 'bg-white'" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono uppercase">
                                </div>

                                <div class="md:col-span-4">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Nama Barang / Komponen *</label>
                                    <input type="text" :name="`items[${idx}][item_name]`" x-model="row.item_name" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Qty PR *</label>
                                    <input type="number" step="0.0001" min="0.0001" :name="`items[${idx}][qty_requested]`" x-model="row.qty_requested" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono">
                                </div>

                                <div class="md:col-span-1">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Satuan *</label>
                                    <select :name="`items[${idx}][unit]`" x-model="row.unit" required class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                        @forelse ($units as $u)
                                            <option value="{{ $u->code }}">{{ $u->code }}</option>
                                        @empty
                                            <option value="PCS">PCS</option>
                                        @endforelse
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Est. Harga Satuan</label>
                                    <input type="number" step="0.0001" min="0" :name="`items[${idx}][estimated_unit_price]`" x-model="row.estimated_unit_price" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-mono">
                                </div>

                                <div class="md:col-span-1 flex justify-end">
                                    <button type="button" @click="removeItem(idx)" :disabled="form.items.length === 1" class="px-2.5 py-1.5 rounded-lg text-xs text-rose-600 hover:bg-rose-50 disabled:opacity-30 cursor-pointer">✕</button>
                                </div>

                                <div class="md:col-span-6">
                                    <input type="text" :name="`items[${idx}][spec_detail]`" x-model="row.spec_detail" placeholder="Spesifikasi teknis..." class="w-full rounded-lg border border-slate-300/80 bg-white px-2.5 py-1 text-xs">
                                </div>

                                <div class="md:col-span-4">
                                    <input type="text" :name="`items[${idx}][remarks]`" x-model="row.remarks" placeholder="Catatan penggunaan / lokasi pemasangan..." class="w-full rounded-lg border border-slate-300/80 bg-white px-2.5 py-1 text-xs">
                                </div>

                                <div class="md:col-span-2 text-right text-[11px] text-slate-600 font-mono">
                                    Sub: <strong x-text="lineTotal(row)"></strong>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mata Uang *</label>
                        <select name="currency" x-model="form.currency" required class="w-full rounded-xl border border-slate-300 bg-slate-50/40 px-3.5 py-2 text-sm">
                            @foreach ($currencies as $curr)
                                <option value="{{ $curr->code }}">{{ $curr->code }} — {{ $curr->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Catatan Pengaju</label>
                        <input type="text" name="notes" x-model="form.notes" placeholder="Catatan tambahan untuk Approval Center & pengadaan..." class="w-full rounded-xl border border-slate-300 bg-slate-50/40 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200 text-xs">
                    <div>
                        Estimasi Total (<span class="font-mono" x-text="form.currency"></span>):
                        <strong class="text-sm font-mono text-slate-900" x-text="grandTotal()"></strong>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button type="submit" name="save_action" value="draft" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-900 cursor-pointer">Simpan Draft</button>
                        <button type="submit" name="save_action" value="submit_approval" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">Ajukan ke Approval Center</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection