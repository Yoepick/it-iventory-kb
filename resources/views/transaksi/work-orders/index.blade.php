@extends('layouts.app')

@section('title', 'PPIC — Work Order & MRP')
@section('page_title', 'PPIC — Work Order (SPK) & Kebutuhan Material')
@section('page_subtitle', 'Penjadwalan produksi dari Sales Order terkunci, pemecahan batch/lini, kalkulasi MRP, serta BOM PPIC ke Master BOM')

@section('content')
@php
    $perms = $permissions ?? ['view' => true, 'create' => true, 'update' => true, 'delete' => true];
    $defaultWoNumber = $nextWoNumber ?? ('WO-' . now()->format('Ym') . '-0001');
@endphp

<div
    x-data="ppicWorkOrderPage({
        defaultWoNumber: @js($defaultWoNumber),
        nextNumberUrl: @js(route('transaksi.work-orders.next-number')),
        storeUrl: @js(route('transaksi.work-orders.store')),
        updateBaseUrl: @js(url('transaksi/work-orders')),
        lockedSoQueue: @js($lockedSoQueue),
        activeProductionLines: @js($activeProductionLines ?? []),
        materialCatalog: @js($materialCatalog ?? []),
        stockBySku: @js($stockBySku),
    })"
    @keydown.escape.window="closeModal(); closeProgressModal();"
    class="py-6 px-6 lg:px-8 w-full"
>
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

    {{-- KPI PPIC --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Antrean SO Locked</div>
            <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['locked_so_open'] ?? 0 }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Masih memiliki sisa qty</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Draft SPK</div>
            <div class="mt-1 text-2xl font-bold text-slate-800">{{ $summary['draft_wo'] ?? 0 }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Menunggu rilis</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Produksi Berjalan</div>
            <div class="mt-1 text-2xl font-bold text-sky-600">{{ $summary['active_wo'] ?? 0 }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Released / In Progress</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">SPK Selesai</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['completed_wo'] ?? 0 }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Completed</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 col-span-2 md:col-span-1">
            <div class="text-xs text-slate-500">Material Shortage</div>
            <div class="mt-1 text-2xl font-bold {{ ($summary['shortage_items'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ $summary['shortage_items'] ?? 0 }}
            </div>
            <div class="text-[11px] text-slate-400 mt-0.5">Perlu pengajuan PR</div>
        </div>
    </div>

    {{-- Navigasi Tab & Tombol Utama --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="activeTab = 'wo'"
                    :class="activeTab === 'wo' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold transition cursor-pointer"
                >
                    Daftar WO / SPK ({{ $workOrders->total() }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'queue'"
                    :class="activeTab === 'queue' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold transition cursor-pointer"
                >
                    Antrean SO Locked ({{ $lockedSoQueue->where('total_remaining_qty', '>', 0)->count() }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'mrp'"
                    :class="activeTab === 'mrp' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold transition cursor-pointer"
                >
                    Kebutuhan Material / MRP ({{ count($mrpSummary) }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'bom'"
                    :class="activeTab === 'bom' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold transition cursor-pointer"
                >
                    BOM PPIC &rarr; Master BOM ({{ count($existingBoms ?? []) }})
                </button>
            </div>

            @if (!empty($perms['create']))
                <button
                    type="button"
                    @click="openCreateModal()"
                    class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition cursor-pointer self-start lg:self-auto"
                >
                    + Buat WO / SPK Baru
                </button>
            @endif
        </div>

        <form x-show="activeTab === 'wo'" method="GET" action="{{ route('transaksi.work-orders.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-3 border-t border-slate-200/70">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari No. WO, Batch, SO, SKU, Lini..."
                class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 outline-none transition"
            >

            <select name="status" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 outline-none transition">
                <option value="">Semua Status WO</option>
                <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft SPK</option>
                <option value="released" @selected(($filters['status'] ?? '') === 'released')>Released</option>
                <option value="in_progress" @selected(($filters['status'] ?? '') === 'in_progress')>In Progress</option>
                <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Completed</option>
                <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Cancelled</option>
            </select>

            <select name="production_line" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 outline-none transition">
                <option value="">Semua Lini Produksi</option>
                @foreach ($productionLines as $line)
                    <option value="{{ $line }}" @selected(($filters['production_line'] ?? '') === $line)>{{ $line }}</option>
                @endforeach
            </select>

            <select name="per_page" onchange="this.form.submit()" class="rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 outline-none transition">
                @foreach ($allowedPerPage ?? [10, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 10) === $size)>Tampil {{ $size }} / hal</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900 cursor-pointer">Filter</button>
                <a href="{{ route('transaksi.work-orders.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    {{-- TAB 1: DAFTAR WO / SPK --}}
    <div x-show="activeTab === 'wo'" class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">No. WO / Batch & Lini</th>
                        <th class="py-3 px-4">Referensi SO Locked</th>
                        <th class="py-3 px-4">Barang Jadi & BOM</th>
                        <th class="py-3 px-4">Progres Produksi</th>
                        <th class="py-3 px-4">Jadwal & Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($workOrders as $wo)
                        @php
                            $woPayload = [
                                'id' => $wo->id,
                                'wo_number' => $wo->wo_number,
                                'batch_code' => $wo->batch_code,
                                'sales_order_id' => $wo->sales_order_id,
                                'sales_order_item_id' => $wo->sales_order_item_id,
                                'bom_code' => $wo->bom_code,
                                'production_line_id' => $wo->production_line_id,
                                'production_line' => $wo->production_line,
                                'warehouse_id' => $wo->warehouse_id,
                                'wo_date' => optional($wo->wo_date)->format('Y-m-d'),
                                'planned_start_date' => optional($wo->planned_start_date)->format('Y-m-d'),
                                'target_date' => optional($wo->target_date)->format('Y-m-d'),
                                'target_qty' => (float) $wo->target_qty,
                                'priority' => $wo->priority,
                                'notes' => $wo->notes,
                            ];
                            $lineBadge = $wo->productionLineMaster
                                ? ($wo->productionLineMaster->code . ' — ' . $wo->productionLineMaster->name)
                                : $wo->production_line;
                        @endphp
                        <tr class="align-top hover:bg-slate-50/70 transition">
                            <td class="py-3 px-4">
                                <div class="font-mono text-xs font-bold text-slate-900">{{ $wo->wo_number }}</div>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if ($wo->batch_code)
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono text-[10px]">
                                            Batch: {{ $wo->batch_code }}
                                        </span>
                                    @endif
                                    @if ($lineBadge)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-medium text-[10px]">
                                            {{ $lineBadge }}
                                        </span>
                                    @endif
                                </div>
                                @if ($wo->priority !== 'normal')
                                    <span class="mt-1 inline-block px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $wo->priority === 'urgent' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $wo->priority }}
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-xs">
                                <div class="font-mono font-semibold text-indigo-700">{{ $wo->salesOrder?->so_number ?? '-' }}</div>
                                <div class="text-slate-700 font-medium">{{ $wo->salesOrder?->customer?->name ?? $wo->salesOrder?->customer_name ?? '-' }}</div>
                                @if ($wo->salesOrder?->customer_po_number)
                                    <div class="text-[11px] text-slate-500">PO: {{ $wo->salesOrder->customer_po_number }}</div>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-xs">
                                <div class="font-mono font-semibold text-slate-900">{{ $wo->finished_good_sku }}</div>
                                <div class="text-slate-700">{{ $wo->item_name }}</div>
                                @if ($wo->bom_code)
                                    <span class="mt-1 inline-block font-mono text-[10px] text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded">
                                        BOM: {{ $wo->bom_code }} ({{ $wo->materials->count() }} material)
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-xs min-w-[180px]">
                                <div class="flex justify-between font-mono text-[11px] mb-1">
                                    <span>{{ rtrim(rtrim(number_format((float) $wo->completed_qty, 2, '.', ','), '0'), '.') ?: '0' }} / {{ rtrim(rtrim(number_format((float) $wo->target_qty, 2, '.', ','), '0'), '.') ?: '0' }} {{ $wo->unit }}</span>
                                    <span class="font-bold text-slate-800">{{ $wo->progress_pct }}%</span>
                                </div>
                                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $wo->progress_pct }}%"></div>
                                </div>
                                @if ((float) $wo->scrap_qty > 0)
                                    <div class="mt-1 text-[11px] text-rose-600 font-mono">
                                        Scrap: {{ rtrim(rtrim(number_format((float) $wo->scrap_qty, 2, '.', ','), '0'), '.') }} {{ $wo->unit }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-xs">
                                @if ($wo->status === 'completed')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Completed</span>
                                @elseif ($wo->status === 'in_progress')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-sky-50 text-sky-700 border border-sky-200">In Progress</span>
                                @elseif ($wo->status === 'released')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">Released</span>
                                @elseif ($wo->status === 'cancelled')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-rose-50 text-rose-700 border border-rose-200">Cancelled</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-700 border border-slate-200">Draft</span>
                                @endif
                                <div class="mt-1 text-[11px] text-slate-500">
                                    Target: {{ optional($wo->target_date)->format('d/m/Y') ?? '-' }}
                                </div>
                            </td>

                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('transaksi.work-orders.cetak.pdf', $wo) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="px-2.5 py-1 rounded-lg text-xs font-medium border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                                    >
                                        SPK PDF
                                    </a>

                                    @if ($wo->status === 'draft')
                                        @if (!empty($perms['update']))
                                            <button type="button" @click="openEditModal(@js($woPayload))" class="px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('transaksi.work-orders.release', $wo) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">
                                                    Rilis SPK
                                                </button>
                                            </form>
                                        @endif
                                    @elseif (in_array($wo->status, ['released', 'in_progress'], true) && !empty($perms['update']))
                                        <button
                                            type="button"
                                            @click="openProgressModal('{{ $wo->wo_number }}', '{{ route('transaksi.work-orders.progress', $wo) }}', {{ (float) $wo->target_qty }}, {{ (float) $wo->completed_qty }}, {{ (float) $wo->scrap_qty }}, '{{ $wo->unit }}')"
                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer"
                                        >
                                            Input Hasil
                                        </button>
                                    @endif

                                    @if (in_array($wo->status, ['draft', 'released'], true) && (float) $wo->completed_qty <= 0 && !empty($perms['delete']))
                                        <form method="POST" action="{{ route('transaksi.work-orders.cancel', $wo) }}" onsubmit="return confirm('Batalkan SPK {{ $wo->wo_number }}?')" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 cursor-pointer">
                                                Batal
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-sm text-slate-500">
                                Belum ada Work Order / SPK. Pilih tab <strong>Antrean SO Locked</strong> atau klik <strong>+ Buat WO / SPK Baru</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($workOrders->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $workOrders->links() }}
            </div>
        @endif
    </div>

    {{-- TAB 2: ANTREAN SO LOCKED SIAP DIJADWALKAN --}}
    <div x-show="activeTab === 'queue'" x-cloak class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">No. SO & Pelanggan</th>
                        <th class="py-3 px-4">SKU Barang Jadi & BOM</th>
                        <th class="py-3 px-4 text-right">Order SO</th>
                        <th class="py-3 px-4 text-right">Sudah SPK</th>
                        <th class="py-3 px-4 text-right">Sisa Belum Dijadwalkan</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($lockedSoQueue as $soRow)
                        @foreach ($soRow['items'] as $itRow)
                            @if ($itRow['remaining_qty'] > 0)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4 text-xs">
                                        <div class="font-mono font-bold text-slate-900">{{ $soRow['so_number'] }}</div>
                                        <div class="text-slate-700">{{ $soRow['customer_name'] }}</div>
                                        <div class="text-[11px] text-slate-400">Kirim: {{ $itRow['delivery_date'] ?? $soRow['delivery_date'] ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-xs">
                                        <div class="font-mono font-semibold text-slate-900">{{ $itRow['finished_good_sku'] }}</div>
                                        <div class="text-slate-600">{{ $itRow['item_name'] }}</div>
                                        <span class="font-mono text-[10px] text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">BOM: {{ $itRow['bom_code'] ?? 'Belum ada' }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-xs">{{ number_format($itRow['ordered_qty'], 2) }} {{ $itRow['unit'] }}</td>
                                    <td class="py-3 px-4 text-right font-mono text-xs text-slate-500">{{ number_format($itRow['scheduled_qty'], 2) }} {{ $itRow['unit'] }}</td>
                                    <td class="py-3 px-4 text-right font-mono text-xs font-bold text-indigo-700">{{ number_format($itRow['remaining_qty'], 2) }} {{ $itRow['unit'] }}</td>
                                    <td class="py-3 px-4 text-right">
                                        <button
                                            type="button"
                                            @click="openCreateFromSoItem({{ $soRow['id'] }}, {{ $itRow['sales_order_item_id'] }})"
                                            class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 cursor-pointer"
                                        >
                                            + Buat SPK
                                        </button>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB 3: REKAP KEBUTUHAN MATERIAL / MRP --}}
    <div x-show="activeTab === 'mrp'" x-cloak class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 bg-amber-50/40 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="text-slate-700">
                Kalkulasi kebutuhan bahan baku & komponen dari seluruh SPK aktif (<strong>Draft, Released, In Progress</strong>) dibandingkan dengan stok Gudang Produksi.
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="py-3 px-4">SKU & Nama Material</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4 text-right">Total Kebutuhan</th>
                        <th class="py-3 px-4 text-right">Sudah Keluar</th>
                        <th class="py-3 px-4 text-right">Sisa Butuh</th>
                        <th class="py-3 px-4 text-right">Stok Gudang</th>
                        <th class="py-3 px-4 text-right">Kekurangan (Shortage)</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($mrpSummary as $mat)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4">
                                <div class="font-mono font-bold text-slate-900">{{ $mat['material_sku'] }}</div>
                                <div class="text-slate-600">{{ $mat['material_name'] }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                    {{ $mat['material_category'] === 'semi_finished' ? 'Setengah Jadi (SFG)' : 'Bahan Baku (RM)' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right font-mono">{{ number_format($mat['total_required'], 4) }} {{ $mat['unit'] }}</td>
                            <td class="py-3 px-4 text-right font-mono text-slate-500">{{ number_format($mat['total_issued'], 4) }} {{ $mat['unit'] }}</td>
                            <td class="py-3 px-4 text-right font-mono font-semibold">{{ number_format($mat['open_need'], 4) }} {{ $mat['unit'] }}</td>
                            <td class="py-3 px-4 text-right font-mono">{{ number_format($mat['on_hand_qty'], 4) }} {{ $mat['unit'] }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $mat['shortage_qty'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ number_format($mat['shortage_qty'], 4) }} {{ $mat['unit'] }}
                            </td>
                            <td class="py-3 px-4">
                                @if ($mat['shortage_qty'] > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-semibold">
                                        Perlu PR Purchasing
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                                        Stok Cukup
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 px-4 text-center text-slate-500">
                                Belum ada kebutuhan material dari SPK aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB 4: BOM PPIC (OTOMATIS MASUK KE MASTER BOM) --}}
    <div x-show="activeTab === 'bom'" x-cloak class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Buat BOM dari PPIC (Otomatis Tersimpan ke Master BOM)</h3>
                    <p class="text-xs text-slate-500">
                        BOM yang disimpan di sini langsung masuk ke <strong>Master BOM</strong> (`bom_headers` & `bom_items`) dan otomatis tersedia untuk kalkulasi WO / SPK.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Sync Otomatis ke Master BOM
                </span>
            </div>

            <form method="POST" action="{{ route('transaksi.work-orders.bom.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode BOM *</label>
                        <input
                            type="text"
                            name="bom_code"
                            x-model="bomForm.bom_code"
                            required
                            placeholder="BOM-FG001-V1"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono uppercase"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">SKU Barang Jadi *</label>
                        <select
                            name="parent_sku"
                            x-model="bomForm.parent_sku"
                            @change="onBomFgChange()"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono"
                        >
                            <option value="">-- Pilih Barang Jadi --</option>
                            @foreach ($finishedGoods ?? [] as $fg)
                                <option value="{{ $fg->sku }}" data-name="{{ $fg->name }}" data-unit="{{ $fg->unit }}">
                                    {{ $fg->sku }} — {{ $fg->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Barang Jadi</label>
                        <input
                            type="text"
                            name="parent_name"
                            x-model="bomForm.parent_name"
                            placeholder="Otomatis terisi dari SKU"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Versi & Tanggal Efektif</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                type="text"
                                name="version"
                                x-model="bomForm.version"
                                placeholder="V1"
                                class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-2.5 py-2 text-sm font-mono uppercase"
                            >
                            <input
                                type="date"
                                name="effective_date"
                                x-model="bomForm.effective_date"
                                class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-2 py-2 text-xs"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Output Qty *</label>
                            <input
                                type="number"
                                step="any"
                                min="0.0001"
                                name="output_qty"
                                x-model.number="bomForm.output_qty"
                                required
                                class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3 py-2 text-sm font-mono"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Satuan *</label>
                            <input
                                type="text"
                                name="output_unit"
                                x-model="bomForm.output_unit"
                                required
                                placeholder="PAIR / PCS"
                                class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3 py-2 text-sm font-mono uppercase"
                            >
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold uppercase tracking-wider text-slate-700">Komposisi Komponen (Bahan Baku & Setengah Jadi)</label>
                        <button
                            type="button"
                            @click="addBomItem()"
                            class="px-3 py-1.5 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 cursor-pointer"
                        >
                            + Tambah Komponen
                        </button>
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                                    <th class="py-2.5 px-3">Jenis</th>
                                    <th class="py-2.5 px-3">SKU Komponen *</th>
                                    <th class="py-2.5 px-3">Nama Komponen</th>
                                    <th class="py-2.5 px-3 text-right">Qty / Unit *</th>
                                    <th class="py-2.5 px-3 text-right">Scrap %</th>
                                    <th class="py-2.5 px-3">Satuan *</th>
                                    <th class="py-2.5 px-3">Keterangan (Remarks)</th>
                                    <th class="py-2.5 px-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(row, idx) in bomForm.items" :key="idx">
                                    <tr>
                                        <td class="py-2 px-2">
                                            <select :name="`items[${idx}][component_type]`" x-model="row.component_type" class="rounded-lg border border-slate-300 px-2 py-1.5">
                                                <option value="raw_material">raw_material</option>
                                                <option value="semi_finished">semi_finished</option>
                                            </select>
                                        </td>
                                        <td class="py-2 px-2">
                                            <input
                                                type="text"
                                                :name="`items[${idx}][component_sku]`"
                                                x-model="row.component_sku"
                                                @change="onBomComponentSkuChange(row)"
                                                list="bomMaterialSkuList"
                                                required
                                                placeholder="RM-002 / SFG-001"
                                                class="w-32 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono uppercase"
                                            >
                                        </td>
                                        <td class="py-2 px-2">
                                            <input
                                                type="text"
                                                :name="`items[${idx}][component_name]`"
                                                x-model="row.component_name"
                                                placeholder="Nama komponen"
                                                class="w-full min-w-[150px] rounded-lg border border-slate-300 px-2.5 py-1.5"
                                            >
                                        </td>
                                        <td class="py-2 px-2">
                                            <input
                                                type="number"
                                                step="any"
                                                min="0.000001"
                                                :name="`items[${idx}][qty_per_unit]`"
                                                x-model.number="row.qty_per_unit"
                                                required
                                                class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-right font-mono"
                                            >
                                        </td>
                                        <td class="py-2 px-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="100"
                                                :name="`items[${idx}][scrap_factor_pct]`"
                                                x-model.number="row.scrap_factor_pct"
                                                class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 text-right font-mono"
                                            >
                                        </td>
                                        <td class="py-2 px-2">
                                            <input
                                                type="text"
                                                :name="`items[${idx}][unit]`"
                                                x-model="row.unit"
                                                required
                                                placeholder="PAIR / KG"
                                                class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono uppercase"
                                            >
                                        </td>
                                        <td class="py-2 px-2">
                                            <input
                                                type="text"
                                                :name="`items[${idx}][remarks]`"
                                                x-model="row.remarks"
                                                placeholder="Catatan allowance / proses"
                                                class="w-40 rounded-lg border border-slate-300 px-2.5 py-1.5"
                                            >
                                        </td>
                                        <td class="py-2 px-2 text-center">
                                            <button type="button" @click="removeBomItem(idx)" class="text-rose-600 hover:bg-rose-50 px-2 py-1 rounded cursor-pointer">✕</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <datalist id="bomMaterialSkuList">
                        @foreach ($materialCatalog ?? [] as $mat)
                            <option value="{{ $mat['sku'] }}">{{ $mat['sku'] }} — {{ $mat['name'] }} ({{ $mat['unit'] }})</option>
                        @endforeach
                    </datalist>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center pt-3 border-t border-slate-200">
                    <div class="md:col-span-2">
                        <input
                            type="text"
                            name="notes"
                            x-model="bomForm.notes"
                            placeholder="Catatan BOM (misal: BOM standar produksi / revisi buyer)"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-xs"
                        >
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="bomForm.is_active" class="rounded border-slate-300 text-emerald-600">
                            <span>Aktifkan di Master BOM</span>
                        </label>

                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 cursor-pointer">
                            Simpan ke Master BOM
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h4 class="text-sm font-semibold text-slate-900">Daftar BOM Tersedia di Master BOM</h4>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                            <th class="py-3 px-4">Kode BOM</th>
                            <th class="py-3 px-4">Versi & Efektif</th>
                            <th class="py-3 px-4">Barang Jadi (SKU & Nama)</th>
                            <th class="py-3 px-4 text-right">Output</th>
                            <th class="py-3 px-4 text-center">Jumlah Bahan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($existingBoms ?? [] as $b)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 font-mono font-bold text-indigo-700">{{ $b->bom_code }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600">
                                    {{ $b->version ?? 'V1' }} · {{ optional($b->effective_date)->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-mono font-semibold text-slate-900">{{ $b->parent_sku }}</span>
                                    <span class="text-slate-600">— {{ $b->parent_name ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-4 text-right font-mono">{{ number_format((float) ($b->output_qty ?: 1), 2) }} {{ $b->output_unit }}</td>
                                <td class="py-3 px-4 text-center font-mono">{{ $b->items->count() }} item</td>
                                <td class="py-3 px-4 text-center">
                                    @if ($b->is_active)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">Aktif</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">Nonaktif</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-slate-500">Belum ada data BOM di Master BOM.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL FORM BUAT / EDIT WO / SPK --}}
    <div
        x-show="modalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-md flex items-center justify-center p-4"
    >
        <div @click.outside="closeModal()" class="bg-white rounded-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] overflow-y-auto shadow-xl">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white z-10">
                <h3 class="text-base font-semibold text-slate-900" x-text="mode === 'create' ? 'Buat Work Order / SPK Baru' : 'Edit Draft SPK — ' + form.wo_number"></h3>
                <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>

            <form :action="formAction" method="POST" class="p-6 space-y-5">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="save_action" :value="saveAction">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-medium text-slate-700">No. WO / SPK *</label>
                            <template x-if="mode === 'create'">
                                <label class="inline-flex items-center gap-1 text-[11px] text-indigo-700 cursor-pointer">
                                    <input type="checkbox" name="auto_number" value="1" x-model="form.auto_number" @change="onAutoNumberChange()" class="rounded border-slate-300">
                                    <span>Auto</span>
                                </label>
                            </template>
                        </div>
                        <input
                            type="text"
                            name="wo_number"
                            x-model="form.wo_number"
                            :readonly="mode === 'create' && form.auto_number"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Kode Batch / Putaran</label>
                        <input
                            type="text"
                            name="batch_code"
                            x-model="form.batch_code"
                            placeholder="Misal: BATCH-01"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Lini / Area Produksi</label>
                        <select
                            name="production_line_id"
                            x-model="form.production_line_id"
                            @change="onProductionLineChange()"
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-indigo-500 outline-none transition"
                        >
                            <option value="">-- Pilih Lini / Area Produksi --</option>
                            <template x-for="pl in activeProductionLines" :key="pl.id">
                                <option
                                    :value="String(pl.id)"
                                    x-text="`${pl.code} — ${pl.name}${pl.process_type ? ' (' + pl.process_type + ')' : ''}`"
                                ></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Sales Order (Locked) *</label>
                        <select
                            name="sales_order_id"
                            x-model="form.sales_order_id"
                            @change="onSalesOrderChange()"
                            :disabled="mode === 'edit'"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800"
                        >
                            <option value="">-- Pilih SO Locked --</option>
                            <template x-for="so in lockedSoQueue" :key="so.id">
                                <option :value="so.id" x-text="`${so.so_number} — ${so.customer_name}`"></option>
                            </template>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">Item Barang Jadi pada SO *</label>
                        <select
                            name="sales_order_item_id"
                            x-model="form.sales_order_item_id"
                            @change="onSoItemChange()"
                            :disabled="mode === 'edit'"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800"
                        >
                            <option value="">-- Pilih Item Barang Jadi --</option>
                            <template x-for="it in availableSoItems()" :key="it.sales_order_item_id">
                                <option :value="it.sales_order_item_id" x-text="`${it.finished_good_sku} — ${it.item_name} (Sisa: ${it.remaining_qty} ${it.unit})`"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">
                            Target Qty Produksi *
                            <span x-show="selectedSoItem()" class="text-indigo-600 font-normal" x-text="selectedSoItem() ? `(Maks sisa: ${selectedSoItem().remaining_qty} ${selectedSoItem().unit})` : ''"></span>
                        </label>
                        <input
                            type="number"
                            step="any"
                            min="0.0001"
                            name="target_qty"
                            x-model.number="form.target_qty"
                            required
                            class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm font-mono text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Gudang Produksi</label>
                        <select name="warehouse_id" x-model="form.warehouse_id" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->code }} — {{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Prioritas</label>
                        <select name="priority" x-model="form.priority" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800">
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal SPK *</label>
                        <input type="date" name="wo_date" x-model="form.wo_date" @change="onWoDateChange()" required class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Rencana Mulai</label>
                        <input type="date" name="planned_start_date" x-model="form.planned_start_date" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Target Selesai</label>
                        <input type="date" name="target_date" x-model="form.target_date" class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800">
                    </div>
                </div>

                {{-- Simulasi Kebutuhan Material & Cek Stok Real-Time --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                            Simulasi Kebutuhan Material BOM & Ketersediaan Stok
                        </h4>
                        <span x-show="selectedSoItem()" class="font-mono text-xs text-emerald-700" x-text="selectedSoItem() ? `BOM: ${selectedSoItem().bom_code || '-'}` : ''"></span>
                    </div>

                    <div class="overflow-x-auto bg-white border border-slate-200 rounded-lg">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
                                    <th class="py-2 px-3">SKU Material</th>
                                    <th class="py-2 px-3">Nama Bahan</th>
                                    <th class="py-2 px-3 text-right">Kebutuhan (+Scrap)</th>
                                    <th class="py-2 px-3 text-right">Stok Gudang</th>
                                    <th class="py-2 px-3 text-right">Kurang (PR)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="m in simulatedMaterials()" :key="m.component_sku">
                                    <tr>
                                        <td class="py-2 px-3 font-mono font-semibold text-slate-900" x-text="m.component_sku"></td>
                                        <td class="py-2 px-3 text-slate-700" x-text="m.component_name"></td>
                                        <td class="py-2 px-3 text-right font-mono font-semibold" x-text="`${m.required_qty.toLocaleString('en-US', { maximumFractionDigits: 4 })} ${m.unit}`"></td>
                                        <td class="py-2 px-3 text-right font-mono" x-text="`${m.on_hand_qty.toLocaleString('en-US', { maximumFractionDigits: 4 })} ${m.unit}`"></td>
                                        <td class="py-2 px-3 text-right font-mono font-bold" :class="m.shortage_qty > 0 ? 'text-rose-600' : 'text-emerald-600'" x-text="`${m.shortage_qty.toLocaleString('en-US', { maximumFractionDigits: 4 })} ${m.unit}`"></td>
                                    </tr>
                                </template>
                                <tr x-show="simulatedMaterials().length === 0">
                                    <td colspan="5" class="py-4 px-3 text-center text-slate-400">
                                        Pilih Sales Order & Item Barang Jadi untuk melihat rincian kebutuhan material otomatis.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Instruksi / Catatan Produksi</label>
                    <textarea name="notes" x-model="form.notes" rows="2" placeholder="Catatan teknis produksi, standar kualitas, atau instruksi khusus..." class="w-full rounded-xl border border-slate-300/90 bg-slate-50/40 px-3.5 py-2 text-sm text-slate-800"></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" @click="saveAction = 'draft'" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-900 cursor-pointer">Simpan Draft SPK</button>
                    <button type="submit" @click="saveAction = 'release'" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 cursor-pointer">Simpan & Rilis SPK</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL INPUT HASIL PRODUKSI --}}
    <div
        x-show="progressModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-md flex items-center justify-center p-4"
    >
        <div @click.outside="closeProgressModal()" class="bg-white rounded-2xl border border-slate-200 w-full max-w-md shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">
                    Realisasi Produksi — <span class="font-mono text-indigo-700" x-text="progressWoNumber"></span>
                </h3>
                <button type="button" @click="closeProgressModal()" class="text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <form :action="progressActionUrl" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="text-xs text-slate-600">
                    Target SPK: <span class="font-mono font-bold text-slate-900" x-text="`${progressTargetQty} ${progressUnit}`"></span>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Total Hasil Baik Akumulasi (Completed Qty) *</label>
                    <input type="number" step="any" min="0" name="completed_qty" x-model.number="progressCompletedQty" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Total Scrap / Reject Akumulasi</label>
                    <input type="number" step="any" min="0" name="scrap_qty" x-model.number="progressScrapQty" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" name="mark_completed" value="1" x-model="progressMarkCompleted" class="rounded border-slate-300">
                    <span>Tandai SPK ini Selesai (Completed)</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="closeProgressModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm text-slate-700">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 cursor-pointer">Simpan Realisasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function ppicWorkOrderPage(config) {
    return {
        activeTab: new URLSearchParams(window.location.search).get('tab') || 'wo',
        modalOpen: false,
        mode: 'create',
        saveAction: 'draft',
        formAction: config.storeUrl,
        lockedSoQueue: config.lockedSoQueue || [],
        activeProductionLines: config.activeProductionLines || [],
        materialCatalog: config.materialCatalog || [],
        stockBySku: config.stockBySku || {},
        progressModalOpen: false,
        progressWoNumber: '',
        progressActionUrl: '',
        progressTargetQty: 0,
        progressCompletedQty: 0,
        progressScrapQty: 0,
        progressUnit: '',
        progressMarkCompleted: false,
        form: {
            id: null,
            auto_number: true,
            wo_number: config.defaultWoNumber,
            batch_code: '',
            sales_order_id: '',
            sales_order_item_id: '',
            bom_code: '',
            production_line_id: '',
            production_line: '',
            warehouse_id: '',
            wo_date: new Date().toISOString().slice(0, 10),
            planned_start_date: new Date().toISOString().slice(0, 10),
            target_date: '',
            target_qty: 0,
            priority: 'normal',
            notes: '',
        },
        bomForm: {
            bom_code: '',
            parent_sku: '',
            parent_name: '',
            version: 'V1',
            output_qty: 1,
            output_unit: 'PAIR',
            effective_date: new Date().toISOString().slice(0, 10),
            notes: '',
            is_active: true,
            items: [
                { component_type: 'raw_material', component_sku: '', component_name: '', qty_per_unit: 1, scrap_factor_pct: 0, unit: 'PAIR', remarks: '' },
            ],
        },

        openCreateModal() {
            this.mode = 'create';
            this.saveAction = 'draft';
            this.formAction = config.storeUrl;
            this.form = {
                id: null,
                auto_number: true,
                wo_number: config.defaultWoNumber,
                batch_code: '',
                sales_order_id: '',
                sales_order_item_id: '',
                bom_code: '',
                production_line_id: '',
                production_line: '',
                warehouse_id: '',
                wo_date: new Date().toISOString().slice(0, 10),
                planned_start_date: new Date().toISOString().slice(0, 10),
                target_date: '',
                target_qty: 0,
                priority: 'normal',
                notes: '',
            };
            this.fetchNextWoNumber();
            this.modalOpen = true;
        },

        openCreateFromSoItem(soId, soItemId) {
            this.openCreateModal();
            this.form.sales_order_id = String(soId);
            this.onSalesOrderChange();
            this.form.sales_order_item_id = String(soItemId);
            this.onSoItemChange();
        },

        openEditModal(wo) {
            this.mode = 'edit';
            this.saveAction = 'draft';
            this.formAction = `${config.updateBaseUrl}/${wo.id}`;
            this.form = {
                id: wo.id,
                auto_number: false,
                wo_number: wo.wo_number,
                batch_code: wo.batch_code || '',
                sales_order_id: String(wo.sales_order_id || ''),
                sales_order_item_id: String(wo.sales_order_item_id || ''),
                bom_code: wo.bom_code || '',
                production_line_id: wo.production_line_id ? String(wo.production_line_id) : '',
                production_line: wo.production_line || '',
                warehouse_id: wo.warehouse_id ? String(wo.warehouse_id) : '',
                wo_date: wo.wo_date || '',
                planned_start_date: wo.planned_start_date || '',
                target_date: wo.target_date || '',
                target_qty: parseFloat(wo.target_qty) || 0,
                priority: wo.priority || 'normal',
                notes: wo.notes || '',
            };
            this.modalOpen = true;
        },

        closeModal() {
            this.modalOpen = false;
        },

        openProgressModal(woNumber, actionUrl, targetQty, completedQty, scrapQty, unit) {
            this.progressWoNumber = woNumber;
            this.progressActionUrl = actionUrl;
            this.progressTargetQty = targetQty;
            this.progressCompletedQty = completedQty;
            this.progressScrapQty = scrapQty;
            this.progressUnit = unit;
            this.progressMarkCompleted = completedQty >= targetQty;
            this.progressModalOpen = true;
        },

        closeProgressModal() {
            this.progressModalOpen = false;
        },

        onProductionLineChange() {
            const pl = this.activeProductionLines.find(p => String(p.id) === String(this.form.production_line_id));
            if (pl) {
                this.form.production_line = pl.process_type ? `${pl.name} (${pl.process_type})` : pl.name;
                if (pl.warehouse_id && !this.form.warehouse_id) {
                    this.form.warehouse_id = String(pl.warehouse_id);
                }
            }
        },

        onBomFgChange() {
            const sel = document.querySelector('select[name="parent_sku"]');
            const opt = sel ? sel.options[sel.selectedIndex] : null;
            if (opt && opt.value) {
                this.bomForm.parent_name = opt.dataset.name || '';
                this.bomForm.output_unit = (opt.dataset.unit || 'PAIR').toUpperCase();
                if (!this.bomForm.bom_code) {
                    this.bomForm.bom_code = `BOM-${opt.value.toUpperCase()}-V1`;
                }
            }
        },

        onBomComponentSkuChange(row) {
            const sku = String(row.component_sku || '').trim().toUpperCase();
            row.component_sku = sku;
            const found = this.materialCatalog.find(m => String(m.sku).toUpperCase() === sku);
            if (found) {
                if (!row.component_name) row.component_name = found.name || '';
                if (found.unit) row.unit = String(found.unit).toUpperCase();
                if (found.category) row.component_type = found.category;
            }
        },

        addBomItem() {
            this.bomForm.items.push({
                component_type: 'raw_material',
                component_sku: '',
                component_name: '',
                qty_per_unit: 1,
                scrap_factor_pct: 0,
                unit: 'PAIR',
                remarks: '',
            });
        },

        removeBomItem(idx) {
            if (this.bomForm.items.length > 1) {
                this.bomForm.items.splice(idx, 1);
            } else {
                this.bomForm.items[0] = {
                    component_type: 'raw_material',
                    component_sku: '',
                    component_name: '',
                    qty_per_unit: 1,
                    scrap_factor_pct: 0,
                    unit: 'PAIR',
                    remarks: '',
                };
            }
        },

        onAutoNumberChange() {
            if (this.mode === 'create' && this.form.auto_number) {
                this.fetchNextWoNumber();
            }
        },

        onWoDateChange() {
            if (this.mode === 'create' && this.form.auto_number) {
                this.fetchNextWoNumber();
            }
        },

        async fetchNextWoNumber() {
            try {
                const url = `${config.nextNumberUrl}?wo_date=${encodeURIComponent(this.form.wo_date || '')}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    if (data.wo_number) {
                        this.form.wo_number = data.wo_number;
                    }
                }
            } catch (e) {}
        },

        selectedSo() {
            return this.lockedSoQueue.find(s => String(s.id) === String(this.form.sales_order_id)) || null;
        },

        availableSoItems() {
            const so = this.selectedSo();
            if (!so) return [];
            if (this.mode === 'edit') return so.items || [];
            return (so.items || []).filter(it => (parseFloat(it.remaining_qty) || 0) > 0);
        },

        selectedSoItem() {
            const so = this.selectedSo();
            if (!so) return null;
            return (so.items || []).find(it => String(it.sales_order_item_id) === String(this.form.sales_order_item_id)) || null;
        },

        onSalesOrderChange() {
            const so = this.selectedSo();
            this.form.sales_order_item_id = '';
            this.form.target_qty = 0;
            if (so) {
                if (so.warehouse_id && !this.form.warehouse_id) {
                    this.form.warehouse_id = String(so.warehouse_id);
                }
                if (so.delivery_date && !this.form.target_date) {
                    this.form.target_date = so.delivery_date;
                }
            }
        },

        onSoItemChange() {
            const it = this.selectedSoItem();
            if (it) {
                this.form.bom_code = it.bom_code || '';
                if (this.mode === 'create') {
                    this.form.target_qty = parseFloat(it.remaining_qty) || 0;
                }
                if (it.delivery_date) {
                    this.form.target_date = it.delivery_date;
                }
            }
        },

        simulatedMaterials() {
            const it = this.selectedSoItem();
            const targetQty = parseFloat(this.form.target_qty) || 0;
            if (!it || !Array.isArray(it.bom_items) || targetQty <= 0) {
                return [];
            }
            const outputQty = parseFloat(it.bom_output_qty) || 1;
            const mult = targetQty / (outputQty > 0 ? outputQty : 1);

            return it.bom_items.map(comp => {
                const sku = String(comp.component_sku || '').toUpperCase();
                const req = +(mult * (parseFloat(comp.qty_per_unit) || 0) * (1 + ((parseFloat(comp.scrap_factor_pct) || 0) / 100))).toFixed(4);
                const onHand = parseFloat(this.stockBySku[sku]) || 0;
                const shortage = Math.max(0, +(req - onHand).toFixed(4));
                return {
                    component_sku: sku,
                    component_name: comp.component_name || sku,
                    unit: comp.unit || '',
                    required_qty: req,
                    on_hand_qty: onHand,
                    shortage_qty: shortage,
                };
            });
        },
    };
}
</script>
@endsection