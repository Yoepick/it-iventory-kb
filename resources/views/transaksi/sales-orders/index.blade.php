@extends('layouts.app')

@section('title', 'Sales Order (Marketing)')
@section('page_title', 'Transaksi Sales Order — Marketing')
@section('page_subtitle', 'Kelola Sales Order (manual/otomatis), approval berjenjang (Marketing -> PPIC/Exim), lalu Lock sebagai acuan perencanaan & BC')

@section('content')
@php
    $defaultUnit = optional($units->first())->code ?? 'PAIR';
    $firstCustomer = $customers->first();
    $baseCurrency = optional($currencies->firstWhere('is_base', true))->code ?? optional($currencies->first())->code ?? 'USD';
    $firstBc = optional($bcDocs->firstWhere('code', 'BC 3.0'))->code ?? optional($bcDocs->first())->code ?? '';
    $todayDate = now()->toDateString();
    $releasedWoMap = $releasedWoBySo ?? [];
@endphp

<div
    x-data="{
        customers: @js($customers),
        currencies: @js($currencies),
        fgList: @js($finishedGoods),
        bomList: @js($activeBoms),
        defaultUnit: @js($defaultUnit),
        nextSoNumberUrl: '{{ route('transaksi.sales-orders.next-number') }}',
        feedUrl: '{{ route('transaksi.sales-orders.notifications.feed') }}',
        markReadUrl: '{{ route('transaksi.sales-orders.notifications.read') }}',
        csrfToken: '{{ csrf_token() }}',
        defaultNextNumber: @js($nextSoNumber ?? ''),
        summary: @js($summary),
        autoNumber: true,
        modalOpen: false,
        modalMode: 'create',
        formAction: '{{ route('transaksi.sales-orders.store') }}',
        notifOpen: false,
        livePolling: true,
        unreadCount: 0,
        lastNotifId: 0,
        notifications: [],
        toasts: [],
        pollTimer: null,
        existingPoName: '',
        existingPoUrl: '',
        removePoAttachment: false,
        form: {
            so_number: @js($nextSoNumber ?? ''),
            customer_po_number: '',
            customer_id: @js($firstCustomer ? (string) $firstCustomer['id'] : ''),
            so_date: '{{ $todayDate }}',
            delivery_date: '',
            warehouse_id: '',
            bc_doc_code: @js($firstCustomer['suggested_bc_doc_code'] ?? $firstBc),
            currency: @js($firstCustomer['currency_code'] ?? $baseCurrency),
            notes: '',
            items: [],
        },
        initRealtime() {
            this.pollNotifications(true);
            this.pollTimer = setInterval(() => {
                if (this.livePolling) {
                    this.pollNotifications(false);
                }
            }, 5000);
        },
        async pollNotifications(isInitial = false) {
            try {
                const params = new URLSearchParams({ after_id: isInitial ? 0 : this.lastNotifId });
                const res = await fetch(`${this.feedUrl}?${params.toString()}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                if (!res.ok) return;
                const data = await res.json();

                this.unreadCount = Number(data.unread_count || 0);
                if (Array.isArray(data.notifications)) {
                    this.notifications = data.notifications;
                }
                if (data.summary) {
                    this.summary = data.summary;
                }
                if (Number(data.last_id || 0) > this.lastNotifId) {
                    this.lastNotifId = Number(data.last_id);
                }

                if (!isInitial && Array.isArray(data.new_notifications) && data.new_notifications.length > 0) {
                    data.new_notifications.forEach(item => this.pushToast(item));
                }
            } catch (_) {}
        },
        pushToast(item) {
            const toastId = item.id + '-' + Date.now();
            this.toasts.unshift({ ...item, toastId });
            if (this.toasts.length > 4) {
                this.toasts = this.toasts.slice(0, 4);
            }
            setTimeout(() => this.dismissToast(toastId), 7000);
        },
        dismissToast(toastId) {
            this.toasts = this.toasts.filter(t => t.toastId !== toastId);
        },
        async markAllRead() {
            try {
                const res = await fetch(this.markReadUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({}),
                });
                if (!res.ok) return;
                const data = await res.json();
                this.unreadCount = Number(data.unread_count || 0);
                this.notifications = this.notifications.map(n => ({ ...n, is_read: true }));
            } catch (_) {}
        },
        badgeByEvent(ev) {
            if (ev === 'submitted') return 'bg-amber-100 text-amber-800 border-amber-200';
            if (ev === 'approved_l1') return 'bg-sky-100 text-sky-800 border-sky-200';
            if (ev === 'approved_l2') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
            if (ev === 'locked') return 'bg-indigo-100 text-indigo-800 border-indigo-200';
            if (ev === 'rejected' || ev === 'unlocked') return 'bg-rose-100 text-rose-800 border-rose-200';
            return 'bg-slate-100 text-slate-700 border-slate-200';
        },
        selectedCustomer() {
            return this.customers.find(c => String(c.id) === String(this.form.customer_id)) || null;
        },
        onCustomerChange() {
            const cust = this.selectedCustomer();
            if (!cust) return;
            if (cust.currency_code) {
                this.form.currency = cust.currency_code;
            }
            if (cust.suggested_bc_doc_code) {
                this.form.bc_doc_code = cust.suggested_bc_doc_code;
            }
        },
        async fetchNextSoNumber() {
            if (!this.autoNumber || this.modalMode !== 'create') return;
            try {
                const params = new URLSearchParams({ so_date: this.form.so_date || '{{ $todayDate }}' });
                const res = await fetch(`${this.nextSoNumberUrl}?${params.toString()}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data && data.so_number) {
                    this.form.so_number = data.so_number;
                }
            } catch (_) {}
        },
        async setAutoNumber(enabled) {
            this.autoNumber = Boolean(enabled);
            if (this.autoNumber && this.modalMode === 'create') {
                await this.fetchNextSoNumber();
            }
        },
        bomsForSku(sku) {
            if (!sku) return this.bomList;
            const matched = this.bomList.filter(b =>
                String(b.parent_sku || '').toLowerCase() === String(sku).toLowerCase()
            );
            return matched.length ? matched : this.bomList;
        },
        bomForSku(sku) {
            const list = this.bomsForSku(sku);
            return list.length ? list[0].bom_code : null;
        },
        selectedBom(row) {
            const code = row.bom_code || this.bomForSku(row.finished_good_sku);
            if (!code) return null;
            return this.bomList.find(b => String(b.bom_code) === String(code)) || null;
        },
        estimatedComponents(row) {
            const bom = this.selectedBom(row);
            if (!bom || !Array.isArray(bom.items)) return [];

            const orderQty = parseFloat(row.qty) || 0;
            const outputQty = parseFloat(bom.output_qty) || 1;
            const ratio = outputQty > 0 ? (orderQty / outputQty) : orderQty;

            return bom.items.map(comp => {
                const qtyPerUnit = parseFloat(comp.qty_per_unit) || 0;
                const scrapPct = parseFloat(comp.scrap_factor_pct) || 0;
                const gross = qtyPerUnit * ratio * (1 + scrapPct / 100);

                return {
                    sku: comp.component_sku || '-',
                    name: comp.component_name || 'Komponen BOM',
                    unit: comp.unit || 'PCS',
                    scrapPct: scrapPct,
                    gross: Number(gross.toFixed(4)),
                };
            });
        },
        makeDefaultItem(firstFg = null) {
            const fg = firstFg || (this.fgList.length ? this.fgList[0] : null);
            const sku = fg ? fg.sku : '';
            return {
                finished_good_sku: sku,
                bom_code: this.bomForSku(sku) || '',
                qty: 100,
                unit: (fg && fg.unit) ? fg.unit : this.defaultUnit,
                unit_price: 0,
                delivery_date: this.form.delivery_date || '',
                remarks: '',
            };
        },
        addItem() {
            this.form.items.push(this.makeDefaultItem());
        },
        removeItem(index) {
            if (this.form.items.length > 1) {
                this.form.items.splice(index, 1);
            }
        },
        onFgChange(index) {
            const row = this.form.items[index];
            const found = this.fgList.find(f => f.sku === row.finished_good_sku);
            if (found && found.unit) {
                row.unit = found.unit;
            }
            const list = this.bomsForSku(row.finished_good_sku);
            row.bom_code = list.length ? String(list[0].bom_code || '') : '';
        },
        lineTotal(row) {
            const qty = parseFloat(row.qty) || 0;
            const price = parseFloat(row.unit_price) || 0;
            return (qty * price).toFixed(2);
        },
        totalQtyCalc() {
            return this.form.items.reduce((acc, r) => acc + (parseFloat(r.qty) || 0), 0);
        },
        totalAmountCalc() {
            return this.form.items.reduce((acc, r) => acc + ((parseFloat(r.qty) || 0) * (parseFloat(r.unit_price) || 0)), 0).toFixed(2);
        },
        async openCreate() {
            this.modalMode = 'create';
            this.formAction = '{{ route('transaksi.sales-orders.store') }}';
            this.autoNumber = true;
            this.existingPoName = '';
            this.existingPoUrl = '';
            this.removePoAttachment = false;

            const firstCust = this.customers.length ? this.customers[0] : null;
            const firstFg = this.fgList.length ? this.fgList[0] : null;
            const defaultCurr = this.currencies.find(cr => cr.is_base) || (this.currencies[0] || { code: 'USD' });

            this.form = {
                so_number: this.defaultNextNumber || '',
                customer_po_number: '',
                customer_id: firstCust ? String(firstCust.id) : '',
                so_date: '{{ $todayDate }}',
                delivery_date: '',
                warehouse_id: '',
                bc_doc_code: (firstCust && firstCust.suggested_bc_doc_code) ? firstCust.suggested_bc_doc_code : @js($firstBc),
                currency: (firstCust && firstCust.currency_code) ? firstCust.currency_code : defaultCurr.code,
                notes: '',
                items: [this.makeDefaultItem(firstFg)],
            };
            this.modalOpen = true;
            await this.fetchNextSoNumber();
        },
        openEdit(so, updateUrl) {
            this.modalMode = 'edit';
            this.formAction = updateUrl;
            this.autoNumber = false;
            this.existingPoName = so.po_attachment_name || (so.po_attachment_path ? 'Lampiran PO' : '');
            this.existingPoUrl = so.po_attachment_url || '';
            this.removePoAttachment = false;

            const mappedItems = (so.items && so.items.length)
                ? so.items.map(it => ({
                    finished_good_sku: it.finished_good_sku ?? '',
                    bom_code: it.bom_code ?? (this.bomForSku(it.finished_good_sku) || ''),
                    qty: it.qty ?? 1,
                    unit: it.unit ?? this.defaultUnit,
                    unit_price: it.unit_price ?? 0,
                    delivery_date: it.delivery_date ? String(it.delivery_date).slice(0, 10) : '',
                    remarks: it.remarks ?? '',
                }))
                : [this.makeDefaultItem()];

            this.form = {
                so_number: so.so_number ?? '',
                customer_po_number: so.customer_po_number ?? '',
                customer_id: so.customer_id ? String(so.customer_id) : '',
                so_date: so.so_date ? String(so.so_date).slice(0, 10) : '{{ $todayDate }}',
                delivery_date: so.delivery_date ? String(so.delivery_date).slice(0, 10) : '',
                warehouse_id: so.warehouse_id ? String(so.warehouse_id) : '',
                bc_doc_code: so.bc_doc_code ?? '',
                currency: so.currency ?? @js($baseCurrency),
                notes: so.notes ?? '',
                items: mappedItems,
            };
            this.modalOpen = true;
        }
    }"
    x-init="initRealtime()"
    @keydown.escape.window="modalOpen = false; notifOpen = false"
>
    {{-- Toast Notifikasi Real-Time --}}
    <div class="fixed top-4 right-4 z-[60] w-full max-w-sm space-y-2.5 pointer-events-none">
        <template x-for="toast in toasts" :key="toast.toastId">
            <div class="pointer-events-auto rounded-2xl border border-slate-200 bg-white/95 backdrop-blur-md shadow-xl p-3.5 transition">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-indigo-600 animate-ping"></span>
                        <span class="text-xs font-bold text-slate-900" x-text="toast.title"></span>
                    </div>
                    <button type="button" @click="dismissToast(toast.toastId)" class="text-xs text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
                </div>
                <p class="mt-1 text-xs text-slate-600" x-text="toast.message"></p>
                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Oleh: <strong class="text-slate-600" x-text="toast.actor_name"></strong></span>
                    <span x-text="toast.time_label"></span>
                </div>
            </div>
        </template>
    </div>

    {{-- Konten Utama (Blur Full saat Modal Terbuka) --}}
    <div
        :class="modalOpen ? 'blur-md pointer-events-none select-none transition duration-200' : 'transition duration-200'"
        class="space-y-6"
    >
        {{-- Approval Center Real-Time --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-indigo-50 border border-indigo-200 flex items-center justify-center text-indigo-700 font-bold text-sm">
                    🔔
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">Approval Center (Real-Time)</h3>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold" :class="livePolling ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="livePolling ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                            <span x-text="livePolling ? 'Live (5d)' : 'Jeda'"></span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Pemantauan otomatis pengajuan SO, Approval Tahap 1 & 2, revisi draft, serta kunci/buka kunci SO.</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="livePolling = !livePolling"
                    class="px-3 py-1.5 rounded-xl border border-slate-300/90 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                >
                    <span x-text="livePolling ? 'Jeda Live' : 'Aktifkan Live'"></span>
                </button>
                <button
                    type="button"
                    @click="notifOpen = !notifOpen; if (notifOpen && unreadCount > 0) markAllRead()"
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 cursor-pointer"
                >
                    <span>Riwayat Approval</span>
                    <span
                        x-show="unreadCount > 0"
                        x-text="unreadCount"
                        class="px-1.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500 text-white"
                    ></span>
                </button>
            </div>
        </div>

        {{-- Panel Riwayat Notifikasi Approval Center --}}
        <div x-show="notifOpen" x-cloak class="bg-white rounded-2xl border border-indigo-200 p-4 space-y-3 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-700">
                    Log Aktivitas & Perubahan Approval Terbaru
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <button type="button" @click="pollNotifications(false)" class="text-indigo-600 hover:underline cursor-pointer">
                        Segarkan Sekarang
                    </button>
                    <button type="button" @click="markAllRead()" class="text-slate-500 hover:underline cursor-pointer">
                        Tandai Semua Dibaca
                    </button>
                </div>
            </div>

            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                <template x-if="notifications.length === 0">
                    <div class="py-6 text-center text-xs text-slate-400">
                        Belum ada aktivitas pengajuan atau perubahan approval.
                    </div>
                </template>
                <template x-for="n in notifications" :key="n.id">
                    <div class="py-2.5 flex items-start justify-between gap-3 text-xs" :class="!n.is_read ? 'bg-indigo-50/40 px-2 rounded-lg' : ''">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border" :class="badgeByEvent(n.event_type)" x-text="n.title"></span>
                                <span class="font-mono font-bold text-slate-800" x-text="n.reference_code"></span>
                            </div>
                            <p class="text-slate-600" x-text="n.message"></p>
                            <div class="text-[11px] text-slate-400">
                                Aktor: <span class="text-slate-600 font-medium" x-text="n.actor_name"></span>
                            </div>
                        </div>
                        <div class="text-right text-[11px] text-slate-400 whitespace-nowrap">
                            <div x-text="n.time_label"></div>
                            <div x-text="n.date_label"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Ringkasan Sales Order --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Total Sales Order</div>
                <div class="mt-1 text-2xl font-bold text-slate-900" x-text="summary.total_so">{{ $summary['total_so'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Menunggu Approval</div>
                <div class="mt-1 text-2xl font-bold text-amber-600" x-text="summary.pending_so">{{ $summary['pending_so'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">Disetujui (Siap Lock)</div>
                <div class="mt-1 text-2xl font-bold text-emerald-600" x-text="summary.approved_so">{{ $summary['approved_so'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs text-slate-500">SO Terkunci (Locked)</div>
                <div class="mt-1 text-2xl font-bold text-indigo-600" x-text="summary.locked_so">{{ $summary['locked_so'] }}</div>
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
                    <h2 class="text-base font-semibold text-slate-900">Daftar Sales Order (Marketing)</h2>
                    <p class="text-xs text-slate-500">Alur: Draft -> Ajukan Approval -> Approval Tahap 1 (Marketing) -> Approval Tahap 2 (PPIC/Exim) -> Kunci SO (Lock).</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('transaksi.sales-orders.export.excel', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition"
                    >
                        Export Excel
                    </a>
                    <a
                        href="{{ route('transaksi.sales-orders.export.pdf', request()->query()) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 transition"
                    >
                        Preview PDF
                    </a>
                    @if ($permissions['create'])
                        <button
                            type="button"
                            @click="openCreate()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer"
                        >
                            + Buat Sales Order
                        </button>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('transaksi.sales-orders.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 pt-3 border-t border-slate-200/70">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari No. SO, PO, SKU FG..."
                    class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                >

                <select name="customer_id" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    <option value="">Semua Pelanggan</option>
                    @foreach ($customers as $cust)
                        <option value="{{ $cust['id'] }}" @selected((string) ($filters['customer_id'] ?? '') === (string) $cust['id'])>
                            {{ $cust['code'] }} — {{ $cust['name'] }}
                        </option>
                    @endforeach
                </select>

                <select name="currency" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    <option value="">Semua Mata Uang</option>
                    @foreach ($currencies as $curr)
                        <option value="{{ $curr->code }}" @selected(($filters['currency'] ?? '') === $curr->code)>
                            {{ $curr->code }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    <option value="">Semua Status SO</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft</option>
                    <option value="pending_approval" @selected(($filters['status'] ?? '') === 'pending_approval')>Menunggu Approval</option>
                    <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Disetujui (Siap Lock)</option>
                    <option value="locked" @selected(($filters['status'] ?? '') === 'locked')>Terkunci (Locked)</option>
                    <option value="in_progress" @selected(($filters['status'] ?? '') === 'in_progress')>Diproses</option>
                    <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Selesai</option>
                    <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Dibatalkan</option>
                </select>

                <select name="bc_doc_code" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    <option value="">Semua Dokumen BC</option>
                    @foreach ($bcDocs as $bc)
                        <option value="{{ $bc->code }}" @selected(($filters['bc_doc_code'] ?? '') === $bc->code)>
                            {{ $bc->code }}
                        </option>
                    @endforeach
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
                    <a href="{{ route('transaksi.sales-orders.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Tabel Sales Order --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="py-3 px-4">No. SO & PO</th>
                            <th class="py-3 px-4">Pelanggan & Kirim</th>
                            <th class="py-3 px-4">BC & Mata Uang</th>
                            <th class="py-3 px-4">Item Barang Jadi (FG) & BOM</th>
                            <th class="py-3 px-4">Status & Jejak Approval</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($salesOrders as $so)
                            @php
                                $releasedWos = $releasedWoMap[$so->id] ?? [];
                                $hasReleasedWo = count($releasedWos) > 0;
                                $releasedWoText = implode(', ', $releasedWos);
                            @endphp
                            <tr class="hover:bg-slate-50/70 align-top">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $so->so_number }}</div>
                                    <div class="text-xs text-slate-500">PO: {{ $so->customer_po_number ?? '-' }}</div>
                                    @if ($so->po_attachment_path)
                                        <div class="mt-0.5">
                                            <a
                                                href="{{ route('transaksi.sales-orders.po-attachment', $so) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1 text-[11px] font-medium text-indigo-600 hover:underline"
                                                title="{{ $so->po_attachment_name ?? 'Lihat Lampiran PO' }}"
                                            >
                                                📎 {{ \Illuminate\Support\Str::limit($so->po_attachment_name ?: 'File PO', 22) }}
                                            </a>
                                        </div>
                                    @endif
                                    <div class="text-[11px] text-slate-400">Tgl SO: {{ optional($so->so_date)->format('d/m/Y') }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900">{{ $so->customer_name_label }}</div>
                                    <div class="text-xs text-slate-500">
                                        @if ($so->customer)
                                            <span class="font-mono">{{ $so->customer->code }}</span>
                                            <span>· {{ strtoupper((string) $so->customer->customer_type) }}</span>
                                            ·
                                        @endif
                                        Kirim: {{ optional($so->delivery_date)->format('d/m/Y') ?? '-' }}
                                        @if ($so->warehouse)
                                            · {{ $so->warehouse->code }}
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-xs">
                                    @if ($so->bc_doc_code)
                                        <span class="inline-flex px-2 py-0.5 rounded-md font-mono font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                            {{ $so->bc_doc_code }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                    <div class="mt-1 font-mono font-semibold text-slate-800">
                                        {{ $so->currency }} {{ number_format((float) $so->total_amount, 2, '.', ',') }}
                                    </div>
                                    @if ($so->currencyMaster && (float) $so->currencyMaster->exchange_rate_to_idr > 0)
                                        <div class="text-[11px] text-slate-400">
                                            Kurs: {{ number_format((float) $so->currencyMaster->exchange_rate_to_idr, 2, '.', ',') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <ul class="space-y-1">
                                        @foreach ($so->items as $it)
                                            <li class="text-slate-700">
                                                <span class="font-mono font-semibold text-slate-900">{{ $it->finished_good_sku }}</span>
                                                <span>{{ $it->item_name }}</span>
                                                <span class="font-semibold text-indigo-700">
                                                    — {{ rtrim(rtrim(number_format((float) $it->qty, 4, '.', ','), '0'), '.') ?: '0' }} {{ $it->unit }}
                                                </span>
                                                @if ($it->bom_code)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono text-[11px] border border-indigo-200">
                                                        BOM: {{ $it->bom_code }}
                                                    </span>
                                                @else
                                                    <span class="text-[11px] text-rose-600">[Tanpa BOM]</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    @php
                                        $badgeClass = match ($so->status) {
                                            'locked' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                                            'approved' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                            'pending_approval' => 'bg-sky-50 text-sky-700 border border-sky-200',
                                            'in_progress' => 'bg-cyan-50 text-cyan-700 border border-cyan-200',
                                            'completed' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
                                            'cancelled' => 'bg-rose-50 text-rose-700 border border-rose-200',
                                            default => 'bg-amber-50 text-amber-800 border border-amber-200',
                                        };
                                    @endphp
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold {{ $badgeClass }}">
                                        {{ $so->status_label }}
                                    </span>
                                    @if ($hasReleasedWo)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                                SPK Released: {{ $releasedWoText }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="mt-1 space-y-0.5 text-[11px] text-slate-500">
                                        <div>
                                            1. Appr. Marketing:
                                            @if ($so->approved_l1_at)
                                                <span class="text-emerald-700 font-medium">✓ {{ $so->approvedL1By?->nama ?? 'OK' }} ({{ $so->approved_l1_at->format('d/m H:i') }})</span>
                                            @else
                                                <span class="text-slate-400">Belum</span>
                                            @endif
                                        </div>
                                        <div>
                                            2. Appr. PPIC/Exim:
                                            @if ($so->approved_l2_at)
                                                <span class="text-emerald-700 font-medium">✓ {{ $so->approvedL2By?->nama ?? 'OK' }} ({{ $so->approved_l2_at->format('d/m H:i') }})</span>
                                            @else
                                                <span class="text-slate-400">Belum</span>
                                            @endif
                                        </div>
                                        <div>
                                            3. Lock SO:
                                            @if ($so->locked_at)
                                                <span class="text-indigo-700 font-medium">🔒 {{ $so->lockedBy?->nama ?? 'Locked' }} ({{ $so->locked_at->format('d/m H:i') }})</span>
                                            @else
                                                <span class="text-slate-400">Belum</span>
                                            @endif
                                        </div>
                                        @if ($so->rejection_reason)
                                            <div class="text-rose-600">Revisi: {{ $so->rejection_reason }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('transaksi.sales-orders.cetak.pdf', $so) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="px-2.5 py-1 rounded-lg text-xs font-medium border {{ in_array($so->status, ['approved', 'locked'], true) ? 'border-slate-800 bg-slate-800 text-white hover:bg-slate-700' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }} transition"
                                        >
                                            Cetak PDF
                                        </a>

                                        @if ($so->status === 'draft')
                                            @if ($permissions['update'])
                                                <button
                                                    type="button"
                                                    @click='openEdit(@json($so), "{{ route('transaksi.sales-orders.update', $so) }}")'
                                                    class="px-2.5 py-1 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 cursor-pointer"
                                                >
                                                    Edit
                                                </button>
                                            @endif

                                            @if ($permissions['create'])
                                                <form
                                                    method="POST"
                                                    action="{{ route('transaksi.sales-orders.submit-approval', $so) }}"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-600 text-white hover:bg-amber-700 cursor-pointer"
                                                    >
                                                        Ajukan Approval
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($permissions['delete'])
                                                <form
                                                    method="POST"
                                                    action="{{ route('transaksi.sales-orders.destroy', $so) }}"
                                                    onsubmit="return confirm('Hapus draft Sales Order {{ $so->so_number }}?')"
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
                                            @endif
                                        @elseif ($so->status === 'pending_approval')
                                            @if ($so->approved_l1_at === null && $permissions['approve_l1'])
                                                <form
                                                    method="POST"
                                                    action="{{ route('transaksi.sales-orders.approve-l1', $so) }}"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-sky-600 text-white hover:bg-sky-700 cursor-pointer"
                                                    >
                                                        Approve Tahap 1
                                                    </button>
                                                </form>
                                            @elseif ($so->approved_l1_at !== null && $permissions['approve_l2'])
                                                <form
                                                    method="POST"
                                                    action="{{ route('transaksi.sales-orders.approve-l2', $so) }}"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer"
                                                    >
                                                        Approve Tahap 2
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($permissions['approve_l1'] || $permissions['approve_l2'])
                                                @if ($hasReleasedWo)
                                                    <button
                                                        type="button"
                                                        disabled
                                                        title="Tidak dapat revisi ke Draft: SPK sudah di-release ({{ $releasedWoText }})"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed"
                                                    >
                                                        Revisi Terkunci
                                                    </button>
                                                @else
                                                    <form
                                                        method="POST"
                                                        action="{{ route('transaksi.sales-orders.reject-to-draft', $so) }}"
                                                        onsubmit="return confirm('Kembalikan SO {{ $so->so_number }} ke Draft untuk revisi?')"
                                                        class="inline"
                                                    >
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                                        >
                                                            Revisi
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        @elseif ($so->status === 'approved')
                                            @if ($permissions['lock'])
                                                <form
                                                    method="POST"
                                                    action="{{ route('transaksi.sales-orders.lock', $so) }}"
                                                    onsubmit="return confirm('Kunci Sales Order {{ $so->so_number }}? Setelah dikunci, data menjadi acuan perencanaan bahan baku & dokumen BC.')"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer"
                                                    >
                                                        Kunci SO (Lock)
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($permissions['approve_l1'] || $permissions['approve_l2'])
                                                @if ($hasReleasedWo)
                                                    <button
                                                        type="button"
                                                        disabled
                                                        title="Tidak dapat revisi ke Draft: SPK sudah di-release ({{ $releasedWoText }})"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed"
                                                    >
                                                        Revisi Terkunci
                                                    </button>
                                                @else
                                                    <form
                                                        method="POST"
                                                        action="{{ route('transaksi.sales-orders.reject-to-draft', $so) }}"
                                                        onsubmit="return confirm('Kembalikan SO {{ $so->so_number }} ke Draft untuk revisi?')"
                                                        class="inline"
                                                    >
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                                        >
                                                            Revisi
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        @elseif ($so->status === 'locked' && $permissions['lock'])
                                            @if ($hasReleasedWo)
                                                <button
                                                    type="button"
                                                    disabled
                                                    title="Buka kunci SO ditolak: SPK sudah di-release ({{ $releasedWoText }})"
                                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed"
                                                >
                                                    Lock Permanen (SPK Released)
                                                </button>
                                            @else
                                                <form
                                                    method="POST"
                                                    action="{{ route('transaksi.sales-orders.unlock', $so) }}"
                                                    onsubmit="return confirm('Buka kunci Sales Order {{ $so->so_number }} kembali menjadi Draft?')"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-500 text-white hover:bg-amber-600 cursor-pointer"
                                                    >
                                                        Buka Kunci (Unlock)
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-4 text-center text-sm text-slate-500">
                                    Belum ada Sales Order. Klik <strong>+ Buat Sales Order</strong> untuk membuat pesanan baru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Bar Paging --}}
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
                <div>
                    @if ($salesOrders->total() > 0)
                        Menampilkan
                        <span class="font-semibold text-slate-900">{{ $salesOrders->firstItem() }}</span>
                        sampai
                        <span class="font-semibold text-slate-900">{{ $salesOrders->lastItem() }}</span>
                        dari
                        <span class="font-semibold text-slate-900">{{ $salesOrders->total() }}</span>
                        Sales Order
                        (Halaman <span class="font-semibold text-slate-900">{{ $salesOrders->currentPage() }}</span> / {{ $salesOrders->lastPage() }})
                    @else
                        Tidak ada data yang ditampilkan
                    @endif
                </div>

                @if ($salesOrders->hasPages())
                    <div>
                        {{ $salesOrders->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Buat / Edit Sales Order dengan Blur Full --}}
    <div
        x-show="modalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-md flex items-center justify-center p-4"
    >
        <div
            @click.outside="modalOpen = false"
            class="bg-white rounded-2xl border border-slate-200 w-full max-w-4xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col"
        >
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                <h3 class="text-base font-semibold text-slate-900" x-text="modalMode === 'create' ? 'Buat Sales Order Baru (Draft)' : 'Edit Draft Sales Order'"></h3>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" enctype="multipart/form-data" class="p-6 space-y-5 overflow-y-auto">
                @csrf
                <template x-if="modalMode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-medium text-slate-700">Nomor SO *</label>
                            <template x-if="modalMode === 'create'">
                                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-[11px]">
                                    <button
                                        type="button"
                                        @click="setAutoNumber(true)"
                                        :class="autoNumber ? 'bg-white text-indigo-700 font-semibold shadow-2xs' : 'text-slate-600'"
                                        class="px-2 py-0.5 rounded-md transition cursor-pointer"
                                    >
                                        Otomatis
                                    </button>
                                    <button
                                        type="button"
                                        @click="setAutoNumber(false)"
                                        :class="!autoNumber ? 'bg-white text-indigo-700 font-semibold shadow-2xs' : 'text-slate-600'"
                                        class="px-2 py-0.5 rounded-md transition cursor-pointer"
                                    >
                                        Manual
                                    </button>
                                </div>
                            </template>
                        </div>
                        <input type="hidden" name="auto_number" :value="autoNumber ? 1 : 0">
                        <input
                            type="text"
                            name="so_number"
                            x-model="form.so_number"
                            :readonly="modalMode === 'create' && autoNumber"
                            required
                            placeholder="SO-202612-0001"
                            :class="(modalMode === 'create' && autoNumber) ? 'bg-slate-100 text-slate-600' : 'bg-slate-50/40 text-slate-800'"
                            class="w-full rounded-xl border border-slate-300/90 px-3.5 py-2 text-sm font-mono uppercase focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">No. PO Pembeli</label>
                        <input type="text" name="customer_po_number" x-model="form.customer_po_number" placeholder="PO-TPB-001" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Pelanggan / Buyer *</label>
                        <select
                            name="customer_id"
                            x-model="form.customer_id"
                            @change="onCustomerChange()"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            <option value="">-- Pilih Pelanggan --</option>
                            <template x-for="c in customers" :key="c.id">
                                <option :value="String(c.id)" x-text="c.code + ' — ' + c.name + ' (' + c.currency_code + ')'"></option>
                            </template>
                        </select>
                    </div>
                </div>

                {{-- Upload Dokumen PO Pelanggan --}}
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-800">Upload Dokumen PO Pelanggan</label>
                            <p class="text-[11px] text-slate-500">Format: PDF, JPG, JPEG, PNG, atau WEBP (maksimal 5 MB).</p>
                        </div>
                        <input
                            type="file"
                            name="po_attachment"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer"
                        >
                    </div>

                    <template x-if="modalMode === 'edit' && existingPoUrl">
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/80 text-xs">
                            <div class="flex items-center gap-2 text-slate-700">
                                <span>File terlampir:</span>
                                <a :href="existingPoUrl" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-600 hover:underline" x-text="existingPoName"></a>
                            </div>
                            <label class="inline-flex items-center gap-1.5 text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_po_attachment" value="1" x-model="removePoAttachment" class="rounded border-slate-300 text-rose-600">
                                <span>Hapus lampiran saat disimpan</span>
                            </label>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal SO *</label>
                        <input
                            type="date"
                            name="so_date"
                            x-model="form.so_date"
                            @change="fetchNextSoNumber()"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Target Kirim</label>
                        <input type="date" name="delivery_date" x-model="form.delivery_date" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Rencana Dokumen BC</label>
                        <select name="bc_doc_code" x-model="form.bc_doc_code" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="">-- Pilih BC --</option>
                            @foreach ($bcDocs as $bc)
                                <option value="{{ $bc->code }}">{{ $bc->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Gudang / Zona Kirim</label>
                        <select name="warehouse_id" x-model="form.warehouse_id" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->code }} — {{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Daftar Item Barang Jadi & Pilihan BOM --}}
                <div class="space-y-3 pt-2 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-700">Item Barang Jadi (FG) & BOM</h4>
                            <p class="text-[11px] text-slate-400">Pilih BOM sesuai SKU FG; wajib memiliki BOM aktif sebelum approval tahap 2 & penguncian SO.</p>
                        </div>
                        <button
                            type="button"
                            @click="addItem()"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 cursor-pointer"
                        >
                            + Tambah Item FG
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(row, idx) in form.items" :key="idx">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 p-3 rounded-xl border border-slate-200/90 bg-slate-50/40 items-end">
                                <div class="md:col-span-4">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Barang Jadi (SKU & Nama)</label>
                                    <select
                                        :name="`items[${idx}][finished_good_sku]`"
                                        x-model="row.finished_good_sku"
                                        @change="onFgChange(idx)"
                                        required
                                        class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                    >
                                        <template x-for="fg in fgList" :key="fg.sku">
                                            <option :value="fg.sku" x-text="fg.sku + ' — ' + fg.name"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="md:col-span-3">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">BOM (`bom_code`)</label>
                                    <select
                                        :name="`items[${idx}][bom_code]`"
                                        x-model="row.bom_code"
                                        class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs font-mono text-slate-800"
                                    >
                                        <option value="">-- Otomatis / Pilih BOM --</option>
                                        <template x-for="b in bomsForSku(row.finished_good_sku)" :key="b.bom_code">
                                            <option :value="b.bom_code" x-text="b.bom_code + (b.version ? ' (' + b.version + ')' : '')"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Qty Order</label>
                                    <input type="number" step="0.0001" min="0.0001" :name="`items[${idx}][qty]`" x-model="row.qty" required class="w-full rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 text-xs font-mono text-slate-800">
                                </div>

                                <div class="md:col-span-1">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Satuan</label>
                                    <select :name="`items[${idx}][unit]`" x-model="row.unit" required class="w-full rounded-lg border border-slate-300/90 bg-white px-2 py-1.5 text-xs text-slate-800">
                                        @forelse ($units as $u)
                                            <option value="{{ $u->code }}">{{ $u->code }}</option>
                                        @empty
                                            <option value="PAIR">PAIR</option>
                                        @endforelse
                                    </select>
                                </div>

                                <div class="md:col-span-1">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Harga</label>
                                    <input type="number" step="0.0001" min="0" :name="`items[${idx}][unit_price]`" x-model="row.unit_price" class="w-full rounded-lg border border-slate-300/90 bg-white px-2 py-1.5 text-xs font-mono text-slate-800">
                                </div>

                                <div class="md:col-span-1 flex justify-end">
                                    <button type="button" @click="removeItem(idx)" :disabled="form.items.length === 1" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 disabled:opacity-30 cursor-pointer">✕</button>
                                </div>

                                <div class="md:col-span-12 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 pt-1">
                                    <div>
                                        BOM Terpilih:
                                        <span class="font-mono font-semibold" :class="(row.bom_code || bomForSku(row.finished_good_sku)) ? 'text-emerald-700' : 'text-rose-600'" x-text="row.bom_code || bomForSku(row.finished_good_sku) || 'Belum ada BOM aktif'"></span>
                                        · Subtotal: <strong class="text-slate-800" x-text="lineTotal(row)"></strong>
                                    </div>
                                    <input type="text" :name="`items[${idx}][remarks]`" x-model="row.remarks" placeholder="Catatan baris / packing / size..." class="flex-1 min-w-[200px] rounded-lg border border-slate-300/80 bg-white px-2.5 py-1 text-xs text-slate-700">
                                </div>

                                <template x-if="estimatedComponents(row).length > 0">
                                    <div class="md:col-span-12 pt-2 border-t border-slate-200/70">
                                        <div class="text-[11px] font-semibold text-indigo-700 mb-1">
                                            Estimasi Komponen BOM Item (termasuk Scrap Factor):
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="(c, cIdx) in estimatedComponents(row)" :key="cIdx">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[11px] text-slate-700">
                                                    <span class="font-mono text-slate-400" x-text="c.sku"></span>
                                                    <strong x-text="c.name"></strong>:
                                                    <span class="font-mono font-semibold text-slate-900" x-text="c.gross"></span>
                                                    <span x-text="c.unit"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mata Uang *</label>
                        <select
                            name="currency"
                            x-model="form.currency"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                        >
                            @foreach ($currencies as $curr)
                                <option value="{{ $curr->code }}">
                                    {{ $curr->code }}{{ $curr->symbol ? ' (' . $curr->symbol . ')' : '' }} — {{ $curr->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Catatan Marketing</label>
                        <input type="text" name="notes" x-model="form.notes" placeholder="Instruksi pengiriman atau syarat pembeli..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200 text-xs text-slate-600">
                    <div>
                        Total Qty: <strong class="text-slate-900" x-text="totalQtyCalc()"></strong>
                        · Total Nilai (<span class="font-mono" x-text="form.currency"></span>): <strong class="text-slate-900" x-text="totalAmountCalc()"></strong>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" name="save_action" value="draft" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-900 cursor-pointer">
                            Simpan Draft
                        </button>
                        <button type="submit" name="save_action" value="submit_approval" class="px-5 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 cursor-pointer">
                            Simpan & Ajukan Approval
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection