@php
    $bell = $bellSummary ?? \App\Support\ApprovalBellService::getSummary();
    $unreadCount = (int) ($bell['unread_count'] ?? 0);
    $bellItems = $bell['items'] ?? collect();
@endphp

<div
    x-data="{ bellOpen: false }"
    @keydown.escape.window="bellOpen = false"
    class="relative"
>
    <button
        type="button"
        @click="bellOpen = !bellOpen"
        aria-label="Notifikasi"
        class="relative inline-flex items-center justify-center w-10 h-10 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition cursor-pointer"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>

        @if ($unreadCount > 0)
            <span class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1.5 rounded-full bg-rose-600 text-white text-[11px] font-bold flex items-center justify-center shadow-sm">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="bellOpen"
        x-cloak
        x-transition.opacity
        @click.outside="bellOpen = false"
        class="fixed sm:absolute right-3 sm:right-0 mt-2 w-[calc(100vw-1.5rem)] sm:w-96 bg-white rounded-2xl border border-slate-200 shadow-xl z-50 overflow-hidden"
    >
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
            <div>
                <div class="text-xs font-bold text-slate-900">Notifikasi Approval</div>
                <div class="text-[11px] text-slate-500">
                    Antrean aktif: {{ $bell['pending_so_count'] ?? 0 }} SO · {{ $bell['pending_pr_count'] ?? 0 }} PR
                </div>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
            @forelse ($bellItems as $item)
                <div class="p-3.5 text-xs flex items-start justify-between gap-2.5 {{ $item->is_read ? 'bg-white opacity-70' : 'bg-indigo-50/30' }}">
                    <a href="{{ $item->url }}" class="block flex-1 space-y-0.5 hover:opacity-90">
                        <div class="flex items-center gap-1.5">
                            @if (! $item->is_read)
                                <span class="w-2 h-2 rounded-full bg-indigo-600 shrink-0"></span>
                            @endif
                            <span class="font-semibold text-slate-900">{{ $item->title }}</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed">{{ $item->message }}</p>
                        <div class="text-[10px] text-slate-400">
                            {{ $item->actor_name }}
                            @if ($item->created_at)
                                · {{ $item->created_at->format('d/m/Y H:i') }}
                            @endif
                        </div>
                    </a>

                    @if (! $item->is_read)
                        <form method="POST" action="{{ route('notifications.read', $item->id) }}" class="shrink-0">
                            @csrf
                            <input type="hidden" name="source" value="{{ $item->source }}">
                            <button
                                type="submit"
                                title="Tandai dibaca"
                                class="px-2 py-1 rounded-md text-[10px] font-semibold border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer"
                            >
                                ✓
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="p-6 text-center text-xs text-slate-500">
                    Belum ada notifikasi baru.
                </div>
            @endforelse
        </div>

        <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs">
            <a href="{{ route('transaksi.approval.index', ['doc' => 'so']) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">
                Approval SO
            </a>
            <a href="{{ route('transaksi.approval.index', ['doc' => 'pr']) }}" class="font-semibold text-amber-700 hover:text-amber-900">
                Approval PR ({{ $bell['pending_pr_count'] ?? 0 }})
            </a>
        </div>
    </div>
</div>