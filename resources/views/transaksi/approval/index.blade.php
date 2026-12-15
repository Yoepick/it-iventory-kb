@extends('layouts.app')

@section('title', 'Approval Center')
@section('page_title', 'Approval Center — Sales Order & Purchase Requisition')
@section('page_subtitle', 'Kelola antrean Approval Sales Order (Tahap 1 & 2, Kunci SO) serta Approval Atasan 1 Tahap Purchase Requisition (Produksi & Non-Produksi)')

@section('content')
@php
    $currentTab = $filters['tab'] ?? 'all_pending';
    $currentDoc = request('doc', 'so');
    $releasedWoMap = $releasedWoBySo ?? [];
    $prQueue = $pendingPrs ?? collect();
    $prHistoryQueue = $historyPrs ?? collect();
    $nonProdPendingCount = $prQueue->where('pr_type', 'non_production')->count();
    $prodPendingCount = $prQueue->where('pr_type', 'production')->count();
    $canApprovePr = !empty($prPerms['approve_l1']) || !empty($perms['approve_l1']);
    $pageOrderIds = $orders->pluck('id')->map(fn ($id) => (int) $id)->all();
@endphp

<div
    x-data="{
        selectedIds: [],
        bulkAction: 'approve_l1',
        prNotifHidden: false,
        rejectModalOpen: false,
        rejectActionUrl: '',
        rejectDocNumber: '',
        rejectReason: '',
        toggleAll(checked, ids) {
            if (checked) {
                this.selectedIds = [...new Set([...this.selectedIds, ...ids])];
            } else {
                this.selectedIds = this.selectedIds.filter(id => !ids.includes(id));
            }
        },
        openRejectModal(docNumber, actionUrl) {
            this.rejectDocNumber = docNumber;
            this.rejectActionUrl = actionUrl;
            this.rejectReason = '';
            this.rejectModalOpen = true;
        }
    }"
    @keydown.escape.window="rejectModalOpen = false"
    class="py-6 px-4 sm:px-6 lg:px-8 w-full space-y-6 bg-slate-50/40"
>
    {{-- Pesan Notifikasi --}}
    @if (session('success'))
        <div class="rounded-2xl bg-emerald-50/90 border border-emerald-200 px-4 py-3.5 text-sm text-emerald-900 flex items-center gap-2.5 shadow-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl bg-rose-50/90 border border-rose-200 px-4 py-3.5 text-sm text-rose-900 flex items-center gap-2.5 shadow-xs">
            <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50/90 border border-rose-200 p-4 text-sm text-rose-900 shadow-xs">
            <div class="font-semibold mb-1">Periksa kembali inputan Anda:</div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Top Bar: Switcher Dokumen & Ringkasan Cepat --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:px-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except('doc'), ['doc' => 'so'])) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold transition {{ $currentDoc !== 'pr' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200/80' }}"
            >
                <span>Sales Order</span>
                <span class="px-1.5 py-0.5 rounded-md text-[11px] {{ $currentDoc !== 'pr' ? 'bg-indigo-500/80 text-white' : 'bg-white text-slate-700' }}">
                    {{ $orders->total() ?? 0 }}
                </span>
            </a>

            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except('doc'), ['doc' => 'pr'])) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold transition {{ $currentDoc === 'pr' ? 'bg-amber-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200/80' }}"
            >
                <span>Purchase Requisition (Tahap 1)</span>
                <span class="px-1.5 py-0.5 rounded-md text-[11px] {{ $currentDoc === 'pr' ? 'bg-amber-500/80 text-white' : 'bg-white text-amber-800' }}">
                    {{ $prQueue->count() }} Pending ({{ $prodPendingCount }} Prod · {{ $nonProdPendingCount }} Non-Prod)
                </span>
            </a>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('transaksi.purchase-requisitions.index') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-300/90 bg-white text-slate-700 hover:bg-slate-50 transition"
            >
                <span>← Halaman Form PR</span>
            </a>
        </div>
    </div>

    {{-- Panel Notifikasi Purchase Requisition (Produksi & Non-Produksi) --}}
    @if (!empty($prNotifications['items']) && $prNotifications['items']->count() > 0)
        <div x-show="prNotifHidden" x-cloak class="bg-white rounded-2xl border border-slate-200/90 px-4 py-3 shadow-xs flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs text-slate-600">
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                <span>Panel Notifikasi Approval PR disembunyikan.</span>
                @if (($prNotifications['unread_count'] ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">
                        {{ $prNotifications['unread_count'] }} Baru
                    </span>
                @endif
            </div>
            <button
                type="button"
                @click="prNotifHidden = false"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer transition"
            >
                Tampilkan Notifikasi
            </button>
        </div>

        <div x-show="!prNotifHidden" x-transition.opacity class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-800">Notifikasi Approval PR</span>
                    @if (($prNotifications['unread_count'] ?? 0) > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">
                            {{ $prNotifications['unread_count'] }} Baru
                        </span>
                    @endif
                    @if ($nonProdPendingCount > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-900 border border-amber-200">
                            {{ $nonProdPendingCount }} PR Non-Produksi Menunggu
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    @if (($prNotifications['unread_count'] ?? 0) > 0)
                        <form method="POST" action="{{ route('transaksi.purchase-requisitions.notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                Tandai semua dibaca
                            </button>
                        </form>
                    @endif

                    <button
                        type="button"
                        @click="prNotifHidden = true"
                        class="px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer transition"
                        title="Sembunyikan panel notifikasi PR"
                    >
                        Sembunyikan
                    </button>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($prNotifications['items'] as $notif)
                    @php
                        $refCode = (string) ($notif->reference_code ?? '');
                        $matchedPr = $prQueue->firstWhere('pr_number', $refCode) ?? ($prHistoryQueue->firstWhere('pr_number', $refCode) ?? null);
                        $notifPrType = $matchedPr?->pr_type;
                        if (! $notifPrType) {
                            $haystack = strtolower((string) ($notif->title ?? '') . ' ' . (string) ($notif->message ?? ''));
                            $notifPrType = str_contains($haystack, 'non-produksi') || str_contains($haystack, 'non_production')
                                ? 'non_production'
                                : (str_contains($haystack, 'produksi') || str_contains($haystack, 'so:') ? 'production' : null);
                        }
                    @endphp
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-lg {{ $notif->is_read ? 'opacity-60' : ($notifPrType === 'non_production' ? 'bg-amber-50/40 px-2.5' : 'bg-indigo-50/25 px-2.5') }}">
                        <div class="text-xs space-y-0.5">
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
                                    · {{ $notif->actor_name }}
                                    @if ($notif->created_at)
                                        ({{ $notif->created_at->format('d/m/Y H:i') }})
                                    @endif
                                </span>
                            </div>
                            <div class="text-slate-600 pl-4">{{ $notif->message }}</div>
                        </div>

                        @if (! $notif->is_read)
                            <form method="POST" action="{{ route('transaksi.purchase-requisitions.notifications.read', $notif->id) }}" class="pl-4 sm:pl-0 shrink-0">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer transition">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Antrean Approval Purchase Requisition --}}
    @if ($currentDoc === 'pr' || $prQueue->count() > 0)
        <div class="bg-white rounded-2xl border border-amber-200/90 shadow-xs overflow-hidden">
            <div class="px-5 py-4 bg-gradient-to-r from-amber-50/90 via-amber-50/40 to-white border-b border-amber-200/80 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <h2 class="text-base font-bold text-slate-900">Antrean Approval Purchase Requisition (Tahap 1 Atasan)</h2>
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5 pl-4">
                        Menyetujui PR Produksi akan otomatis memperbarui status kebutuhan material <strong class="text-emerald-700">Work Order</strong> terkait menjadi <code class="px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[11px] text-slate-800">pr_approved</code>, serta memproses PR Non-Produksi.
                    </p>
                </div>

                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    {{ $prQueue->count() }} Menunggu ({{ $nonProdPendingCount }} Non-Prod)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4">No. PR & Tipe</th>
                            <th class="py-3 px-4">Acuan SO / Dept</th>
                            <th class="py-3 px-4">Rincian Item</th>
                            <th class="py-3 px-4">Estimasi Nilai</th>
                            <th class="py-3 px-4">Pengaju</th>
                            <th class="py-3 px-4 text-right">Aksi Atasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($prQueue as $pr)
                            <tr class="align-top hover:bg-amber-50/20 transition">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $pr->pr_number }}</div>
                                    <span class="mt-1.5 inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $pr->pr_type === 'production' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ $pr->pr_type_label ?? ($pr->pr_type === 'non_production' ? 'Non-Produksi' : 'Produksi') }}
                                    </span>
                                    <div class="mt-1 text-[11px] text-slate-400">Tgl: {{ optional($pr->pr_date)->format('d/m/Y') }}</div>
                                </td>

                                <td class="py-3.5 px-4 text-xs">
                                    @if ($pr->pr_type === 'production')
                                        <div class="font-mono font-semibold text-indigo-700">SO: {{ $pr->so_number_snapshot ?? '-' }}</div>
                                    @else
                                        <div class="font-semibold text-slate-900">Dept: {{ $pr->department_code }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $pr->expense_category }}</div>
                                    @endif

                                    @if ($pr->bc_doc_code)
                                        <div class="mt-1 inline-flex px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 font-mono text-[11px] text-amber-800">
                                            BC: {{ $pr->bc_doc_code }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-xs">
                                    <ul class="space-y-1">
                                        @foreach ($pr->items ?? [] as $it)
                                            <li class="text-slate-700 flex items-baseline gap-1.5">
                                                <span class="text-slate-300">•</span>
                                                <span>
                                                    @if ($it->item_sku)
                                                        <span class="font-mono font-semibold text-slate-900">{{ $it->item_sku }}</span>
                                                    @endif
                                                    <span>{{ $it->item_name }}</span>
                                                    <strong class="text-indigo-700 font-mono">
                                                        ({{ rtrim(rtrim(number_format((float) $it->qty_requested, 4, '.', ','), '0'), '.') ?: '0' }} {{ $it->unit }})
                                                    </strong>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap font-mono text-xs font-bold text-slate-800">
                                    {{ $pr->currency }} {{ number_format((float) $pr->estimated_total, 2, '.', ',') }}
                                </td>

                                <td class="py-3.5 px-4 text-xs text-slate-600">
                                    <div class="font-medium text-slate-800">{{ $pr->submittedBy?->nama ?? 'Pengaju PR' }}</div>
                                    @if ($pr->submitted_at)
                                        <div class="text-[11px] text-slate-400">{{ $pr->submitted_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    @if ($canApprovePr)
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('transaksi.approval.pr.approve', $pr) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 shadow-2xs cursor-pointer transition">
                                                    Approve PR
                                                </button>
                                            </form>

                                            <button
                                                type="button"
                                                @click="openRejectModal('{{ $pr->pr_number }}', '{{ route('transaksi.approval.pr.reject', $pr) }}')"
                                                class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-rose-200 bg-rose-50/70 text-rose-700 hover:bg-rose-100 cursor-pointer transition"
                                            >
                                                Revisi
                                            </button>
                                        </div>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg text-xs bg-slate-100 text-slate-500">Menunggu Atasan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-4 text-center text-xs text-slate-500">
                                    Tidak ada Purchase Requisition yang menunggu approval di Approval Center.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Riwayat (History) Approval Purchase Requisition — hanya tampil pada tab PR --}}
    @if ($currentDoc === 'pr')
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Riwayat Approval Purchase Requisition</h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Menampilkan PR (Produksi & Non-Produksi) yang telah disetujui (<code class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 font-mono text-[11px]">approved</code>) maupun dikembalikan ke <code class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-800 font-mono text-[11px]">draft</code> untuk revisi.
                    </p>
                </div>

                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-200/80 text-slate-800">
                    {{ $prHistoryQueue->count() }} Riwayat
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4">No. PR & Tipe</th>
                            <th class="py-3 px-4">Acuan SO / Dept</th>
                            <th class="py-3 px-4">Rincian Item</th>
                            <th class="py-3 px-4">Estimasi Nilai</th>
                            <th class="py-3 px-4">Status & Jejak Approval</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($prHistoryQueue as $hPr)
                            <tr class="align-top hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $hPr->pr_number }}</div>
                                    <span class="mt-1.5 inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $hPr->pr_type === 'production' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ $hPr->pr_type_label ?? ($hPr->pr_type === 'non_production' ? 'Non-Produksi' : 'Produksi') }}
                                    </span>
                                    <div class="mt-1 text-[11px] text-slate-400">Tgl: {{ optional($hPr->pr_date)->format('d/m/Y') }}</div>
                                </td>

                                <td class="py-3.5 px-4 text-xs">
                                    @if ($hPr->pr_type === 'production')
                                        <div class="font-mono font-semibold text-indigo-700">SO: {{ $hPr->so_number_snapshot ?? '-' }}</div>
                                    @else
                                        <div class="font-semibold text-slate-900">Dept: {{ $hPr->department_code }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $hPr->expense_category }}</div>
                                    @endif

                                    @if ($hPr->bc_doc_code)
                                        <div class="mt-1 inline-flex px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 font-mono text-[11px] text-amber-800">
                                            BC: {{ $hPr->bc_doc_code }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-xs">
                                    <ul class="space-y-1">
                                        @foreach ($hPr->items ?? [] as $it)
                                            <li class="text-slate-700 flex items-baseline gap-1.5">
                                                <span class="text-slate-300">•</span>
                                                <span>
                                                    @if ($it->item_sku)
                                                        <span class="font-mono font-semibold text-slate-900">{{ $it->item_sku }}</span>
                                                    @endif
                                                    <span>{{ $it->item_name }}</span>
                                                    <strong class="text-indigo-700 font-mono">
                                                        ({{ rtrim(rtrim(number_format((float) $it->qty_requested, 4, '.', ','), '0'), '.') ?: '0' }} {{ $it->unit }})
                                                    </strong>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap font-mono text-xs font-bold text-slate-800">
                                    {{ $hPr->currency }} {{ number_format((float) $hPr->estimated_total, 2, '.', ',') }}
                                </td>

                                <td class="py-3.5 px-4 text-xs">
                                    @if ($hPr->status === 'approved')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            ✓ Disetujui (Approved)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            ↩ Dikembalikan ke Draft
                                        </span>
                                    @endif

                                    <div class="mt-1.5 space-y-0.5 text-[11px] text-slate-500">
                                        <div>Pengaju: <span class="text-slate-700 font-medium">{{ $hPr->submittedBy?->nama ?? '-' }}</span></div>
                                        @if ($hPr->approved_at)
                                            <div>
                                                Diproses: <span class="text-emerald-700 font-medium">{{ $hPr->approvedBy?->nama ?? 'Atasan' }}</span>
                                                ({{ \Illuminate\Support\Carbon::parse($hPr->approved_at)->format('d/m/Y H:i') }})
                                            </div>
                                        @endif
                                        @if ($hPr->rejection_reason)
                                            <div class="mt-1 px-2 py-1 rounded-lg bg-rose-50/80 border border-rose-100 text-rose-700">
                                                Catatan: {{ $hPr->rejection_reason }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 px-4 text-center text-xs text-slate-500">
                                    Belum ada riwayat approval Purchase Requisition.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Bagian Sales Order --}}
    @if ($currentDoc !== 'pr')
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'all_pending'])) }}"
                class="bg-white rounded-2xl border p-4 shadow-2xs transition {{ $currentTab === 'all_pending' ? 'border-indigo-500 ring-2 ring-indigo-500/15 bg-indigo-50/15' : 'border-slate-200/90 hover:border-slate-300' }}"
            >
                <div class="text-xs font-medium text-slate-500">Antrean & Locked</div>
                <div class="mt-1.5 text-2xl font-bold text-slate-900">{{ $counts['all_pending'] ?? 0 }}</div>
            </a>

            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'stage_1'])) }}"
                class="bg-white rounded-2xl border p-4 shadow-2xs transition {{ $currentTab === 'stage_1' ? 'border-sky-500 ring-2 ring-sky-500/15 bg-sky-50/15' : 'border-slate-200/90 hover:border-slate-300' }}"
            >
                <div class="text-xs font-medium text-slate-500">Tahap 1 (Marketing)</div>
                <div class="mt-1.5 text-2xl font-bold text-sky-600">{{ $counts['stage_1'] ?? 0 }}</div>
            </a>

            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'stage_2'])) }}"
                class="bg-white rounded-2xl border p-4 shadow-2xs transition {{ $currentTab === 'stage_2' ? 'border-amber-500 ring-2 ring-amber-500/15 bg-amber-50/15' : 'border-slate-200/90 hover:border-slate-300' }}"
            >
                <div class="text-xs font-medium text-slate-500">Tahap 2 (PPIC/Exim)</div>
                <div class="mt-1.5 text-2xl font-bold text-amber-600">{{ $counts['stage_2'] ?? 0 }}</div>
            </a>

            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'ready_lock'])) }}"
                class="bg-white rounded-2xl border p-4 shadow-2xs transition {{ $currentTab === 'ready_lock' ? 'border-emerald-500 ring-2 ring-emerald-500/15 bg-emerald-50/15' : 'border-slate-200/90 hover:border-slate-300' }}"
            >
                <div class="text-xs font-medium text-slate-500">Siap Lock</div>
                <div class="mt-1.5 text-2xl font-bold text-emerald-600">{{ $counts['ready_lock'] ?? 0 }}</div>
            </a>

            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'locked'])) }}"
                class="bg-white rounded-2xl border p-4 shadow-2xs transition {{ $currentTab === 'locked' ? 'border-indigo-500 ring-2 ring-indigo-500/15 bg-indigo-50/15' : 'border-slate-200/90 hover:border-slate-300' }}"
            >
                <div class="text-xs font-medium text-slate-500">Terkunci (History)</div>
                <div class="mt-1.5 text-2xl font-bold text-indigo-600">{{ $counts['locked'] ?? 0 }}</div>
            </a>

            <a
                href="{{ route('transaksi.approval.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'history'])) }}"
                class="bg-white rounded-2xl border p-4 shadow-2xs transition {{ $currentTab === 'history' ? 'border-slate-700 ring-2 ring-slate-700/15 bg-slate-50' : 'border-slate-200/90 hover:border-slate-300' }}"
            >
                <div class="text-xs font-medium text-slate-500">Semua History</div>
                <div class="mt-1.5 text-2xl font-bold text-slate-800">{{ $counts['history'] ?? 0 }}</div>
            </a>
        </div>

        {{-- Filter & Aksi Massal --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Sales Order Approval & History</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Sales Order yang sudah dikunci (<strong class="text-indigo-700">Locked</strong>) tetap ditampilkan sebagai history/arsip acuan perencanaan material & dokumen BC.
                    </p>
                </div>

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
                        class="rounded-xl border border-slate-300/90 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 outline-none transition"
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
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 disabled:opacity-40 shadow-2xs cursor-pointer transition"
                    >
                        Proses Terpilih (<span x-text="selectedIds.length"></span>)
                    </button>
                </form>
            </div>

            <form method="GET" action="{{ route('transaksi.approval.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3.5 border-t border-slate-100">
                <input type="hidden" name="tab" value="{{ $currentTab }}">

                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari No. SO, PO, Pelanggan, SKU..."
                    class="rounded-xl border border-slate-300/90 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                >

                <select name="customer_id" class="rounded-xl border border-slate-300/90 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition">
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
                    class="rounded-xl border border-slate-300/90 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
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
                    <a href="{{ route('transaksi.approval.index', ['tab' => $currentTab]) }}" class="px-3.5 py-2 rounded-xl border border-slate-300/90 bg-white text-slate-600 text-sm hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Tabel Approval & History Sales Order --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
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
                                $releasedWos = $releasedWoMap[$so->id] ?? [];
                                $hasReleasedWo = count($releasedWos) > 0;
                                $releasedWoText = implode(', ', $releasedWos);
                            @endphp
                            <tr class="align-top transition {{ $isLockedHistory ? 'bg-indigo-50/25 hover:bg-indigo-50/45' : 'hover:bg-slate-50/80' }}">
                                <td class="py-3.5 px-3">
                                    <input
                                        type="checkbox"
                                        value="{{ $so->id }}"
                                        x-model.number="selectedIds"
                                        class="rounded border-slate-300 text-indigo-600 cursor-pointer"
                                    >
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $so->so_number }}</div>
                                    <div class="text-xs text-slate-600 mt-0.5">PO: {{ $so->customer_po_number ?? '-' }}</div>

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

                                <td class="py-3.5 px-4 text-xs">
                                    <div class="font-semibold text-slate-900">
                                        {{ $so->customer?->name ?? $so->customer_name ?? '-' }}
                                    </div>
                                    @if ($so->customer?->code)
                                        <div class="font-mono text-[11px] text-slate-500">{{ $so->customer->code }}</div>
                                    @endif
                                    <div class="mt-1 font-mono font-bold text-slate-800">
                                        {{ $so->currency }} {{ number_format((float) $so->total_amount, 2, '.', ',') }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        Kirim: {{ optional($so->delivery_date)->format('d/m/Y') ?? '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-xs">
                                    <ul class="space-y-1.5">
                                        @foreach ($so->items as $it)
                                            @php
                                                $skuUpper = strtoupper((string) $it->finished_good_sku);
                                                $resolvedBom = $it->bom_code ?: ($activeBomSkus[$skuUpper] ?? null);
                                            @endphp
                                            <li class="text-slate-700">
                                                <span class="font-mono font-semibold text-slate-900">{{ $it->finished_good_sku }}</span>
                                                <span>{{ $it->item_name }}</span>
                                                <span class="font-semibold text-indigo-700 font-mono">
                                                    — {{ rtrim(rtrim(number_format((float) $it->qty, 4, '.', ','), '0'), '.') ?: '0' }} {{ $it->unit }}
                                                </span>
                                                @if ($resolvedBom)
                                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[10px] border border-emerald-200">
                                                        BOM: {{ $resolvedBom }}
                                                    </span>
                                                @else
                                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-mono text-[10px] border border-rose-200">
                                                        Tanpa BOM
                                                    </span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>

                                <td class="py-3.5 px-4 text-xs">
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

                                    @if ($hasReleasedWo)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                                SPK Released: {{ $releasedWoText }}
                                            </span>
                                        </div>
                                    @endif

                                    <div class="mt-2 space-y-0.5 text-[11px] text-slate-500">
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
                                            <div class="mt-1 px-2 py-1 rounded bg-rose-50/80 text-rose-700">Catatan: {{ $so->rejection_reason }}</div>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($so->po_attachment_path)
                                            <a
                                                href="{{ route('transaksi.sales-orders.po-attachment', $so) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="px-2.5 py-1.5 rounded-xl text-xs font-medium border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition"
                                                title="{{ $so->po_attachment_name ?? 'Lihat Dokumen PO' }}"
                                            >
                                                Lihat PO
                                            </a>
                                        @endif

                                        <a
                                            href="{{ route('transaksi.sales-orders.cetak.pdf', $so) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="px-2.5 py-1.5 rounded-xl text-xs font-medium border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 transition"
                                        >
                                            PDF SO
                                        </a>

                                        @if ($so->status === 'pending_approval' && $so->approved_l1_at === null && !empty($perms['approve_l1']))
                                            <form method="POST" action="{{ route('transaksi.approval.approve-l1', $so) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-sky-600 text-white hover:bg-sky-700 cursor-pointer transition">
                                                    Approve Tahap 1
                                                </button>
                                            </form>
                                        @elseif ($so->status === 'pending_approval' && $so->approved_l1_at !== null && $so->approved_l2_at === null && !empty($perms['approve_l2']))
                                            <form method="POST" action="{{ route('transaksi.approval.approve-l2', $so) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer transition">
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
                                                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer transition">
                                                    Kunci SO (Lock)
                                                </button>
                                            </form>
                                        @elseif ($so->status === 'locked')
                                            <span class="px-2.5 py-1 rounded-xl text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Arsip Locked
                                            </span>
                                            @if (!empty($perms['lock']))
                                                @if ($hasReleasedWo)
                                                    <button
                                                        type="button"
                                                        disabled
                                                        title="Buka kunci ditolak: SPK sudah di-release ({{ $releasedWoText }})"
                                                        class="px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed"
                                                    >
                                                        Lock Permanen (SPK Released)
                                                    </button>
                                                @else
                                                    <form
                                                        method="POST"
                                                        action="{{ route('transaksi.approval.unlock', $so) }}"
                                                        onsubmit="return confirm('Buka kunci Sales Order {{ $so->so_number }} kembali ke Draft?')"
                                                        class="inline"
                                                    >
                                                        @csrf
                                                        <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-amber-500 text-white hover:bg-amber-600 cursor-pointer transition">
                                                            Buka Kunci (Unlock)
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        @endif

                                        @if (in_array($so->status, ['pending_approval', 'approved'], true) && (!empty($perms['approve_l1']) || !empty($perms['approve_l2'])))
                                            @if ($hasReleasedWo)
                                                <button
                                                    type="button"
                                                    disabled
                                                    title="Tidak dapat revisi ke Draft: SPK sudah di-release ({{ $releasedWoText }})"
                                                    class="px-2.5 py-1.5 rounded-xl text-xs font-medium bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed"
                                                >
                                                    Revisi Terkunci
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="openRejectModal('{{ $so->so_number }}', '{{ route('transaksi.approval.reject', $so) }}')"
                                                    class="px-2.5 py-1.5 rounded-xl text-xs font-semibold border border-rose-200 bg-rose-50/70 text-rose-700 hover:bg-rose-100 cursor-pointer transition"
                                                >
                                                    Revisi
                                                </button>
                                            @endif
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
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-600">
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
    @endif

    {{-- Modal Alasan Revisi / Kembalikan ke Draft --}}
    <div
        x-show="rejectModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-md flex items-center justify-center p-4"
    >
        <div @click.outside="rejectModalOpen = false" class="bg-white rounded-2xl border border-slate-200 w-full max-w-md shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                <h3 class="text-base font-bold text-slate-900">
                    Kembalikan ke Draft — <span class="font-mono text-indigo-700" x-text="rejectDocNumber"></span>
                </h3>
                <button type="button" @click="rejectModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 cursor-pointer transition">✕</button>
            </div>

            <form :action="rejectActionUrl" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Revisi / Pengembalian *</label>
                    <textarea
                        name="rejection_reason"
                        x-model="rejectReason"
                        rows="3"
                        required
                        placeholder="Tuliskan catatan revisi..."
                        class="w-full rounded-xl border border-slate-300/90 bg-slate-50/50 px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300/90 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 shadow-2xs cursor-pointer transition">
                        Kembalikan ke Draft
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection