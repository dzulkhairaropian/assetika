<div class="overflow-x-auto">
    <table class="w-full whitespace-nowrap text-left text-xs text-gray-800 dark:text-gray-200">
        <thead class="border-y border-gray-100 bg-gray-50 text-left text-xs font-medium text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
            <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                <th>Date</th>
                @if(!$compact)<th>Product</th>@endif
                <th>Type</th>
                <th>Stock Change</th>
                <th>Recipient / Processed By</th>
                <th>Cost</th>
                <th>Notes & Evidence</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($transactions as $tx)
                <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.03] [&>td]:px-4 [&>td]:py-2.5">
                    <td class="tabular-nums">{{ $tx->transaction_date?->format('d M Y') ?? '—' }}
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $tx->transaction_date?->format('H:i') }}</p>
                    </td>
                    @if(!$compact)
                        <td>
                            @if($tx->consumable)
                                <a class="font-semibold hover:text-brand-600 dark:hover:text-brand-400" href="{{ route('consumables.show', $tx->consumable) }}">{{ $tx->consumable->product?->name ?? 'Unknown product' }}</a>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $tx->consumable->product?->brand?->name }}</p>
                            @else
                                Deleted item
                            @endif
                        </td>
                    @endif
                    <td>
                        @if($tx->isRestock())
                            <x-ui.badge color="success" size="sm" lucideIcon="circle-plus">Restock</x-ui.badge>
                        @else
                            <x-ui.badge color="primary" size="sm" lucideIcon="log-out">Checkout</x-ui.badge>
                        @endif
                    </td>
                    <td class="tabular-nums">
                        <strong>{{ $tx->isRestock() ? '+' : '−' }}{{ number_format($tx->quantity) }}</strong>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $tx->quantity_before }} → {{ $tx->quantity_after }}</p>
                    </td>
                    <td>
                        {{ $tx->checkedOutToUser?->name ?? '—' }}
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">By {{ $tx->user?->name ?? 'System' }}</p>
                    </td>
                    <td class="tabular-nums">
                        Rp {{ number_format($tx->total_cost, 0, ',', '.') }}
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Rp {{ number_format($tx->unit_cost, 0, ',', '.') }} each</p>
                    </td>
                    <td class="min-w-36 max-w-64 whitespace-normal break-words">
                        {{ $tx->notes ?: ($tx->evidence_file_path ? '' : '—') }}
                        @if($tx->evidence_file_path)
                            <a href="{{ $tx->getEvidenceUrl() }}" target="_blank" rel="noopener" class="flex items-center gap-1 font-medium text-brand-600 hover:underline dark:text-brand-400">
                                <i data-lucide="paperclip" class="size-3.5"></i>Evidence
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <x-empty-state :columns="$compact ? 6 : 7" variant="activity" :filterable="!$compact" title="No stock transactions"
                    description="Receipts and issues will appear here when stock moves." />
            @endforelse
        </tbody>
    </table>
</div>
