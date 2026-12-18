<div class="lg:overflow-x-auto">
    <table class="asset-grid ui-table">
        <caption class="sr-only">{{ $compact ? 'Recent transactions' : 'Consumable transactions' }}</caption>
        <thead>
            <tr>
                @if(!$compact)<th scope="col" class="lg:w-1/5 lg:pl-4!">Product</th>@endif
                <th scope="col" @class(['lg:pl-4!' => $compact])>
                    @if($compact) Date @else <x-common.sortable-header column="transaction_date" :label="$sorts['transaction_date']" /> @endif
                </th>
                <th scope="col">Movement</th>
                <th scope="col">
                    @if($compact) Ending Stock @else <x-common.sortable-header column="quantity_after" :label="$sorts['quantity_after']" /> @endif
                </th>
                <th scope="col">Recipient / Staff</th>
                <th scope="col">
                    @if($compact) Total Cost @else <x-common.sortable-header column="total_cost" :label="$sorts['total_cost']" /> @endif
                </th>
                <th scope="col" class="lg:pr-4!">Notes &amp; Evidence</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $tx)
                <tr>
                    @if(!$compact)
                        <td class="asset-identity wrap-anywhere lg:pl-4!">
                            @if($tx->consumable)
                                @php $product = $tx->consumable->product; @endphp
                                <a href="{{ route('consumables.show', $tx->consumable) }}" class="text-brand-600 hover:underline dark:text-brand-400">
                                    <span class="font-sans text-theme-sm font-medium">{{ $product?->name ?? 'Unknown product' }}</span>
                                </a>
                                @if($product?->brand)<p class="ui-meta">{{ $product->brand->name }}</p>@endif
                            @else
                                <span class="ui-muted">Deleted item</span>
                            @endif
                        </td>
                    @endif
                    <td @class(['tabular-nums lg:whitespace-nowrap', 'asset-identity lg:pl-4!' => $compact]) @if(!$compact) data-label="Date" @endif>
                        @if($tx->transaction_date)
                            <time datetime="{{ $tx->transaction_date->toIso8601String() }}">
                                {{ $tx->transaction_date->format('d M Y') }}
                                <span class="ui-meta lg:block">{{ $tx->transaction_date->format('H:i') }}</span>
                            </time>
                        @else
                            —
                        @endif
                    </td>
                    <td data-label="Movement" class="lg:whitespace-nowrap">
                        @if($tx->isRestock())
                            <x-ui.badge color="success" size="sm" lucideIcon="circle-plus">Restock</x-ui.badge>
                        @else
                            <x-ui.badge color="primary" size="sm" lucideIcon="log-out">Checkout</x-ui.badge>
                        @endif
                        <p class="mt-0.5 text-theme-xs font-medium tabular-nums">
                            {{ $tx->isRestock() ? '+' : '−' }}{{ number_format($tx->quantity) }} {{ Str::plural('unit', $tx->quantity) }}
                        </p>
                    </td>
                    <td data-label="Ending stock" class="tabular-nums lg:whitespace-nowrap">
                        <span class="sr-only">Before and after</span>
                        {{ number_format($tx->quantity_before) }} → {{ number_format($tx->quantity_after) }}
                    </td>
                    <td data-label="Recipient / Staff" class="wrap-anywhere lg:max-w-44">
                        {{ $tx->checkedOutToUser?->name ?? '—' }}
                        <p class="ui-meta">By {{ $tx->user?->name ?? 'System' }}</p>
                    </td>
                    <td data-label="Total cost" class="tabular-nums lg:whitespace-nowrap">
                        {{ $tx->total_cost === null ? '—' : 'Rp '.number_format($tx->total_cost, 0, ',', '.') }}
                        @if($tx->unit_cost !== null)
                            <p class="ui-meta">Rp {{ number_format($tx->unit_cost, 0, ',', '.') }} each</p>
                        @endif
                    </td>
                    <td data-label="Notes &amp; evidence" class="wrap-anywhere lg:max-w-64 lg:pr-4!">
                        @if($tx->notes)
                            <p class="whitespace-pre-line">{{ $tx->notes }}</p>
                        @elseif(!$tx->evidence_file_path)
                            —
                        @endif
                        @if($tx->evidence_file_path)
                            <a href="{{ $tx->getEvidenceUrl() }}" target="_blank" rel="noopener"
                               class="asset-link inline-flex items-center gap-1">
                                <i data-lucide="paperclip" class="size-3.5" aria-hidden="true"></i> Evidence
                                <span class="sr-only">(opens in a new tab)</span>
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <x-empty-state :columns="$compact ? 6 : 7" variant="activity" :filterable="!$compact"
                    title="No stock transactions" description="Restocks and checkouts will appear here when stock moves.">
                    @if(!$compact)
                        <a class="empty-primary" href="{{ route('consumables.index') }}">
                            <i data-lucide="package" class="size-4" aria-hidden="true"></i> View Inventory
                        </a>
                    @endif
                </x-empty-state>
            @endforelse
        </tbody>
    </table>
</div>
