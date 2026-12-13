@extends('layouts.app')

@section('title', 'Approval Center Sales Order')
@section('page_title', 'Approval Center — Sales Order')
@section('page_subtitle', 'Kelola antrean Approval Tahap 1 (Marketing), Approval Tahap 2 (PPIC/Exim), Kunci SO (Lock), serta pantau riwayat SO terkunci')

@section('content')
@php
    $currentTab = $filters['tab'] ?? 'all_pending';
@endphp

<div
    x-data="{
        selectedIds: [],
        bulkAction: 'approve_l1',
        rejectModalOpen: false,
        rejectActionUrl: '',
        rejectSoNumber: '',
        rejectReason: '',
        toggleAll(checked, ids) {
            if (checked) {
                this.selectedIds = [...new Set([...this.selectedIds, ...ids])];
            } else {
                this.selectedIds = this.selectedIds.filter(id => !ids.includes(id));
            }
        },
        openRejectModal(soNumber, actionUrl) {
            this.rejectSoNumber = soNumber;
            this.rejectActionUrl = actionUrl;
            this.rejectReason = '';
            this.rejectModalOpen = true;
        }
    }"
    @keydown.escape.window="rejectModalOpen = false"
    class="space-y-6"
>
    {{-- Pesan Notifikasi --}}
    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
            {{ session('error') }}
        </div>
    @endif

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

    {{-- Ringkasan Antrean & History --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <a
            href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'all_pending'])) }}"
            class="bg-white rounded-2xl border p-4 transition {{ $currentTab === 'all_pending' ? 'border-indigo-500 ring-2 ring-indigo-500/15' : 'border-slate-200 hover:border-slate-300' }}"
        >
            <div class="text-xs text-slate-500">Antrean & Locked</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $counts['all_pending'] ?? 0 }}</div>
        </a>

        <a
            href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'stage_1'])) }}"
            class="bg-white rounded-2xl border p-4 transition {{ $currentTab === 'stage_1' ? 'border-sky-500 ring-2 ring-sky-500/15' : 'border-slate-200 hover:border-slate-300' }}"
        >
            <div class="text-xs text-slate-500">Tahap 1 (Marketing)</div>
            <div class="mt-1 text-2xl font-bold text-sky-600">{{ $counts['stage_1'] ?? 0 }}</div>
        </a>

        <a
            href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'stage_2'])) }}"
            class="bg-white rounded-2xl border p-4 transition {{ $currentTab === 'stage_2' ? 'border-amber-500 ring-2 ring-amber-500/15' : 'border-slate-200 hover:border-slate-300' }}"
        >
            <div class="text-xs text-slate-500">Tahap 2 (PPIC/Exim)</div>
            <div class="mt-1 text-2xl font-bold text-amber-600">{{ $counts['stage_2'] ?? 0 }}</div>
        </a>

        <a
            href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'ready_lock'])) }}"
            class="bg-white rounded-2xl border p-4 transition {{ $currentTab === 'ready_lock' ? 'border-emerald-500 ring-2 ring-emerald-500/15' : 'border-slate-200 hover:border-slate-300' }}"
        >
            <div class="text-xs text-slate-500">Siap Lock</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $counts['ready_lock'] ?? 0 }}</div>
        </a>

        <a
            href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'locked'])) }}"
            class="bg-white rounded-2xl border p-4 transition {{ $currentTab === 'locked' ? 'border-indigo-500 ring-2 ring-indigo-500/15' : 'border-slate-200 hover:border-slate-300' }}"
        >
            <div class="text-xs text-slate-500">Terkunci (History)</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $counts['locked'] ?? 0 }}</div>
        </a>

        <a
            href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'history'])) }}"
            class="bg-white rounded-2xl border p-4 transition {{ $currentTab === 'history' ? 'border-slate-700 ring-2 ring-slate-700/15' : 'border-slate-200 hover:border-slate-300' }}"
        >
            <div class="text-xs text-slate-500">Semua History</div>
            <div class="mt-1 text-2xl font-bold text-slate-800">{{ $counts['history'] ?? 0 }}</div>
        </a>
    </div>

    {{-- Filter & Aksi Massal --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Sales Order Approval & History</h2>
                <p class="text-xs text-slate-500">
                    Sales Order yang sudah dikunci (<strong class="text-indigo-700">Locked</strong>) tetap ditampilkan sebagai history/arsip acuan perencanaan material & dokumen BC.
                </p>
            </div>

            {{-- Form Aksi Massal --}}
            <form
                method="POST"
                action="{{ route('transaksi.approval.bulk-action') }}"
                onsubmit="return confirm('Jalankan aksi massal pada Sales Order yang dipilih?')"
                class="flex flex-wrap items-center gap-2"
            >
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="order_ids[]" :value="id">
                </template>

                <select
                    name="action_type"
                    x-model="bulkAction"
                    class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3 py-2 text-xs font-medium text-slate-800"
                >
                    @if (!empty($perms['approve_l1']))
                        <option value="approve_l1">Bulk Approve Tahap 1</option>
                    @endif
                    @if (!empty($perms['approve_l2']))
                        <option value="approve_l2">Bulk Approve Tahap 2</option>
                    @endif
                    @if (!empty($perms['lock']))
                        <option value="lock">Bulk Kunci SO (Lock)</option>
                    @endif
                </select>

                <button
                    type="submit"
                    :disabled="selectedIds.length === 0"
                    class="px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 disabled:opacity-40 cursor-pointer"
                >
                    Proses Terpilih (<span x-text="selectedIds.length"></span>)
                </button>
            </form>
        </div>

        <form method="GET" action="{{ route('transaksi.approval.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input type="hidden" name="tab" value="{{ $currentTab }}">

            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari No. SO, PO, Pelanggan, SKU..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="customer_id" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
                <option value="">Semua Pelanggan</option>
                @foreach ($customers as $cust)
                    <option value="{{ $cust->id }}" @selected((string) ($filters['customer_id'] ?? '') === (string) $cust->id)>
                        {{ $cust->code }} — {{ $cust->name }}
                    </option>
                @endforeach
            </select>

            <select
                name="per_page"
                onchange="this.form.submit()"
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >
                @foreach ($allowedPerPage ?? [10, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 15) === $size)>
                        Tampil {{ $size }} / hal
                    </option>
                @endforeach
            </select>

            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 transition cursor-pointer">
                    Terapkan Filter
                </button>
                <a href="{{ route('transaksi.approval.index', ['tab' => $currentTab]) }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 text-slate-600 text-sm hover:bg-slate-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Approval & History --}}
    @php
        $pageOrderIds = $orders->pluck('id')->map(fn ($id) => (int) $id)->all();
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-3 w-10">
                            <input
                                type="checkbox"
                                @change="toggleAll($event.target.checked, @js($pageOrderIds))"
                                class="rounded border-slate-300 text-indigo-600 cursor-pointer"
                            >
                        </th>
                        <th class="py-3 px-4">No. SO, PO & Dokumen PO</th>
                        <th class="py-3 px-4">Pelanggan & Nilai</th>
                        <th class="py-3 px-4">Item FG & Status BOM</th>
                        <th class="py-3 px-4">Status & Jejak Approval / Lock</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $so)
                        @php
                            $isLockedHistory = $so->status === 'locked';
                        @endphp
                        <tr class="align-top transition {{ $isLockedHistory ? 'bg-indigo-50/20 hover:bg-indigo-50/40' : 'hover:bg-slate-50/70' }}">
                            <td class="py-3 px-3">
                                <input
                                    type="checkbox"
                                    value="{{ $so->id }}"
                                    x-model.number="selectedIds"
                                    class="rounded border-slate-300 text-indigo-600 cursor-pointer"
                                >
                            </td>

                            <td class="py-3 px-4">
                                <div class="font-mono text-xs font-bold text-slate-900">{{ $so->so_number }}</div>
                                <div class="text-xs text-slate-600">PO: {{ $so->customer_po_number ?? '-' }}</div>

                                @if ($so->po_attachment_path)
                                    <div class="mt-1.5">
                                        <a
                                            href="{{ route('transaksi.sales-orders.po-attachment', $so) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition"
                                            title="{{ $so->po_attachment_name ?? 'Lihat Dokumen PO' }}"
                                        >
                                            <span>📎</span>
                                            <span>Lihat Dokumen PO</span>
                                            @if ($so->po_attachment_name)
                                                <span class="text-indigo-500 font-normal">({{ \Illuminate\Support\Str::limit($so->po_attachment_name, 18) }})</span>
                                            @endif
                                        </a>
                                    </div>
                                @else
                                    <div class="mt-1 text-[11px] text-slate-400">Tanpa lampiran PO</div>
                                @endif

                                <div class="mt-1 text-[11px] text-slate-400">
                                    Tgl SO: {{ optional($so->so_date)->format('d/m/Y') }}
                                    @if ($so->bc_doc_code)
                                        · <span class="font-mono text-amber-700">{{ $so->bc_doc_code }}</span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3 px-4 text-xs">
                                <div class="font-semibold text-slate-900">
                                    {{ $so->customer?->name ?? $so->customer_name ?? '-' }}
                                </div>
                                @if ($so->customer?->code)
                                    <div class="font-mono text-[11px] text-slate-500">{{ $so->customer->code }}</div>
                                @endif
                                <div class="mt-1 font-mono font-semibold text-slate-800">
                                    {{ $so->currency }} {{ number_format((float) $so->total_amount, 2, '.', ',') }}
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Kirim: {{ optional($so->delivery_date)->format('d/m/Y') ?? '-' }}
                                </div>
                            </td>

                            <td class="py-3 px-4 text-xs">
                                <ul class="space-y-1">
                                    @foreach ($so->items as $it)
                                        @php
                                            $skuUpper = strtoupper((string) $it->finished_good_sku);
                                            $resolvedBom = $it->bom_code ?: ($activeBomSkus[$skuUpper] ?? null);
                                        @endphp
                                        <li class="text-slate-700">
                                            <span class="font-mono font-semibold text-slate-900">{{ $it->finished_good_sku }}</span>
                                            <span>{{ $it->item_name }}</span>
                                            <span class="font-semibold text-indigo-700">
                                                — {{ rtrim(rtrim(number_format((float) $it->qty, 4, '.', ','), '0'), '.') ?: '0' }} {{ $it->unit }}
                                            </span>
                                            @if ($resolvedBom)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[10px] border border-emerald-200">
                                                    BOM: {{ $resolvedBom }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-mono text-[10px] border border-rose-200">
                                                    Tanpa BOM
                                                </span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>

                            <td class="py-3 px-4 text-xs">
                                @if ($so->status === 'locked')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                        🔒 Locked (History)
                                    </span>
                                @elseif ($so->status === 'approved')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Disetujui (Siap Lock)
                                    </span>
                                @elseif ($so->status === 'pending_approval' && $so->approved_l1_at === null)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                        Menunggu Tahap 1
                                    </span>
                                @elseif ($so->status === 'pending_approval' && $so->approved_l1_at !== null)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        Menunggu Tahap 2
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $so->status_label }}
                                    </span>
                                @endif

                                <div class="mt-1.5 space-y-0.5 text-[11px] text-slate-500">
                                    <div>
                                        1. Marketing:
                                        @if ($so->approved_l1_at)
                                            <span class="text-emerald-700 font-medium">✓ {{ $so->approvedL1By?->nama ?? 'OK' }} ({{ $so->approved_l1_at->format('d/m H:i') }})</span>
                                        @else
                                            <span class="text-slate-400">Belum</span>
                                        @endif
                                    </div>
                                    <div>
                                        2. PPIC/Exim:
                                        @if ($so->approved_l2_at)
                                            <span class="text-emerald-700 font-medium">✓ {{ $so->approvedL2By?->nama ?? 'OK' }} ({{ $so->approved_l2_at->format('d/m H:i') }})</span>
                                        @else
                                            <span class="text-slate-400">Belum</span>
                                        @endif
                                    </div>
                                    <div>
                                        3. Lock:
                                        @if ($so->locked_at)
                                            <span class="text-indigo-700 font-medium">🔒 {{ $so->lockedBy?->nama ?? 'Locked' }} ({{ $so->locked_at->format('d/m H:i') }})</span>
                                        @else
                                            <span class="text-slate-400">Belum</span>
                                        @endif
                                    </div>
                                    @if ($so->rejection_reason)
                                        <div class="text-rose-600">Catatan: {{ $so->rejection_reason }}</div>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    @if ($so->po_attachment_path)
                                        <a
                                            href="{{ route('transaksi.sales-orders.po-attachment', $so) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="px-2.5 py-1 rounded-lg text-xs font-medium border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition"
                                            title="{{ $so->po_attachment_name ?? 'Lihat Dokumen PO' }}"
                                        >
                                            Lihat PO
                                        </a>
                                    @endif

                                    <a
                                        href="{{ route('transaksi.sales-orders.cetak.pdf', $so) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition"
                                    >
                                        PDF SO
                                    </a>

                                    @if ($so->status === 'pending_approval' && $so->approved_l1_at === null && !empty($perms['approve_l1']))
                                        <form method="POST" action="{{ route('transaksi.approval.approve-l1', $so) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-sky-600 text-white hover:bg-sky-700 cursor-pointer">
                                                Approve Tahap 1
                                            </button>
                                        </form>
                                    @elseif ($so->status === 'pending_approval' && $so->approved_l1_at !== null && $so->approved_l2_at === null && !empty($perms['approve_l2']))
                                        <form method="POST" action="{{ route('transaksi.approval.approve-l2', $so) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer">
                                                Approve Tahap 2
                                            </button>
                                        </form>
                                    @elseif ($so->status === 'approved' && !empty($perms['lock']))
                                        <form
                                            method="POST"
                                            action="{{ route('transaksi.approval.lock', $so) }}"
                                            onsubmit="return confirm('Kunci Sales Order {{ $so->so_number }}? Data akan tersimpan sebagai history & acuan material/BC.')"
                                            class="inline"
                                        >
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">
                                                Kunci SO (Lock)
                                            </button>
                                        </form>
                                    @elseif ($so->status === 'locked')
                                        <span class="px-2 py-1 rounded-lg text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            Arsip Locked
                                        </span>
                                        @if (!empty($perms['lock']))
                                            <form
                                                method="POST"
                                                action="{{ route('transaksi.sales-orders.unlock', $so) }}"
                                                onsubmit="return confirm('Buka kunci Sales Order {{ $so->so_number }} kembali ke Draft?')"
                                                class="inline"
                                            >
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-medium text-amber-700 hover:bg-amber-50 cursor-pointer">
                                                    Buka Kunci
                                                </button>
                                            </form>
                                        @endif
                                    @endif

                                    @if (in_array($so->status, ['pending_approval', 'approved'], true) && (!empty($perms['approve_l1']) || !empty($perms['approve_l2'])))
                                        <button
                                            type="button"
                                            @click="openRejectModal('{{ $so->so_number }}', '{{ route('transaksi.approval.reject', $so) }}')"
                                            class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer"
                                        >
                                            Revisi
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-sm text-slate-500">
                                Tidak ada Sales Order pada tab/filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Paging --}}
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
            <div>
                @if ($orders->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-900">{{ $orders->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-slate-900">{{ $orders->lastItem() }}</span>
                    dari
                    <span class="font-semibold text-slate-900">{{ $orders->total() }}</span>
                    Sales Order
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>

            @if ($orders->hasPages())
                <div>
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Alasan Revisi / Kembalikan ke Draft --}}
    <div
        x-show="rejectModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-md flex items-center justify-center p-4"
    >
        <div @click.outside="rejectModalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-md shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">
                    Kembalikan ke Draft — <span class="font-mono text-indigo-700" x-text="rejectSoNumber"></span>
                </h3>
                <button type="button" @click="rejectModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="rejectActionUrl" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Alasan Revisi / Pengembalian *</label>
                    <textarea
                        name="rejection_reason"
                        x-model="rejectReason"
                        rows="3"
                        required
                        placeholder="Tuliskan catatan revisi untuk Marketing..."
                        class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 cursor-pointer">
                        Kembalikan ke Draft
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection