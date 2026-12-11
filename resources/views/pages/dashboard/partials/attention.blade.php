@php
    $signals = [
        ['count' => $overdueLoansCount ?? 0, 'label' => 'Overdue', 'desc' => 'Overdue loans', 'icon' => 'calendar-clock', 'tone' => 'danger', 'url' => route('asset-transactions.index', ['tab' => 'overdue'])],
        ['count' => $slaOverdueTicketsCount ?? 0, 'label' => 'SLA', 'desc' => 'SLA breached', 'icon' => 'alarm-clock', 'tone' => 'danger', 'url' => route('tickets.index')],
        ['count' => $lowStockConsumablesCount ?? 0, 'label' => 'Low Stock', 'desc' => 'Low stock', 'icon' => 'package-minus', 'tone' => 'warning', 'url' => route('consumables.index')],
        ['count' => $expiringWarrantiesCount ?? 0, 'label' => 'Warranty', 'desc' => 'Warranty ≤30d', 'icon' => 'shield-alert', 'tone' => 'warning', 'url' => route('assets.index', ['aging' => ['warranty_30d']])],
        ['count' => $expiringRenewalsCount ?? 0, 'label' => 'Renewals', 'desc' => 'Renewals ≤30d', 'icon' => 'file-clock', 'tone' => 'warning', 'url' => route('renewals.index')],
        ['count' => $assetsOlderThan4Years->count() ?? 0, 'label' => 'Aging', 'desc' => 'Aging 4+ years', 'icon' => 'hourglass', 'tone' => 'orange', 'url' => route('assets.replacements')],
    ];
    $toneClasses = [
        'danger' => ['text' => 'text-error-500', 'bg' => 'bg-error-500/10', 'hover' => 'hover:border-error-500/40'],
        'warning' => ['text' => 'text-warning-500', 'bg' => 'bg-warning-500/10', 'hover' => 'hover:border-warning-500/40'],
        'orange' => ['text' => 'text-orange-500', 'bg' => 'bg-orange-500/10', 'hover' => 'hover:border-orange-500/40'],
    ];
    $activeSignals = collect($signals)->filter(fn ($s) => $s['count'] > 0)->values();
    $total = $activeSignals->sum('count');
@endphp

<div class="flex w-fit max-w-full flex-wrap items-center gap-x-2 gap-y-1.5 rounded-2xl border border-gray-200 bg-white px-3 py-2 shadow-xs dark:border-gray-800 dark:bg-gray-900">
    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
        <i data-lucide="alert-triangle" class="h-3.5 w-3.5"></i>
    </span>
    <span class="text-sm font-semibold text-gray-900 dark:text-white">Needs Attention</span>
    <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $total }} items · {{ $activeSignals->count() }} signals</span>

    @if ($activeSignals->isEmpty())
        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
            <i data-lucide="check" class="h-3 w-3"></i> All clear
        </span>
    @else
        <span class="mx-0.5 h-5 w-px bg-gray-200 dark:bg-gray-800"></span>
        @foreach ($activeSignals as $signal)
            @php $tone = $toneClasses[$signal['tone']] ?? $toneClasses['warning']; @endphp
            <a href="{{ $signal['url'] }}" title="{{ $signal['desc'] }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-2.5 py-1 text-xs transition-colors dark:border-gray-800 dark:bg-gray-950 {{ $tone['hover'] }}">
                <i data-lucide="{{ $signal['icon'] }}" class="h-3.5 w-3.5 {{ $tone['text'] }}"></i>
                <span class="font-bold tabular-nums {{ $tone['text'] }}">{{ number_format($signal['count']) }}</span>
                <span class="font-medium text-gray-600 dark:text-gray-300">{{ $signal['label'] }}</span>
            </a>
        @endforeach
    @endif
</div>
