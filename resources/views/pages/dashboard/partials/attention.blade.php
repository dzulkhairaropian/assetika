@php
    $signals = [
        ['count' => $overdueLoansCount ?? 0, 'desc' => 'Overdue loans', 'icon' => 'calendar-clock', 'tone' => 'danger', 'url' => route('asset-transactions.index', ['tab' => 'overdue'])],
        ['count' => $slaOverdueTicketsCount ?? 0, 'desc' => 'SLA breaches', 'icon' => 'alarm-clock', 'tone' => 'danger', 'url' => route('tickets.index')],
        ['count' => $lowStockConsumablesCount ?? 0, 'desc' => 'Low stock', 'icon' => 'package-minus', 'tone' => 'warning', 'url' => route('consumables.index')],
        ['count' => $expiringWarrantiesCount ?? 0, 'desc' => 'Warranty ≤ 30d', 'icon' => 'shield-alert', 'tone' => 'warning', 'url' => route('assets.index', ['aging' => ['warranty_30d']])],
        ['count' => $expiringRenewalsCount ?? 0, 'desc' => 'Renewals ≤ 30d', 'icon' => 'file-clock', 'tone' => 'warning', 'url' => route('renewals.index')],
        ['count' => $aging, 'desc' => 'Aging 4+ years', 'icon' => 'hourglass', 'tone' => 'warning', 'url' => route('assets.replacements')],
    ];
    $activeSignals = collect($signals)->where('count', '>', 0);
    $total = $activeSignals->sum('count');
@endphp

<section class="it-panel flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2 sm:px-5" aria-labelledby="attention-title">
    <div class="flex min-h-11 items-center gap-2 lg:flex-col lg:items-start lg:justify-center lg:gap-0">
        <h2 id="attention-title" class="font-semibold">Needs Attention</h2>
        @if($total)
            <span class="it-muted text-xs">{{ number_format($total) }} {{ Str::plural('item', $total) }} · {{ $activeSignals->count() }} {{ Str::plural('signal', $activeSignals->count()) }}</span>
        @endif
    </div>
    @if($activeSignals->isEmpty())
        <p class="flex items-center gap-1.5 font-medium text-success-700 dark:text-success-300">
            <i data-lucide="check-circle" aria-hidden="true"></i> All clear
        </p>
    @else
        <div class="flex flex-wrap items-center gap-x-3 max-sm:grid max-sm:w-full max-sm:grid-cols-2">
            @foreach($activeSignals as $signal)
                <a href="{{ $signal['url'] }}" class="flex min-h-11 items-center gap-1.5 text-xs font-medium hover:underline 2xl:text-sm">
                    <span @class(['inline-flex items-center gap-1 rounded-full px-2 py-1 tabular-nums',
                        $signal['tone'] === 'danger'
                            ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300'
                            : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
                    ])>
                        <i data-lucide="{{ $signal['icon'] }}" aria-hidden="true"></i>
                        {{ number_format($signal['count']) }}
                    </span>
                    {{ $signal['desc'] }}
                </a>
            @endforeach
        </div>
    @endif
</section>
