@extends('layouts.app')

@section('content')
    @php
        $product = $consumable->product;
        $unitCost = $consumable->purchase_cost;
        $stats = [
            'Available' => number_format($consumable->quantity).' units',
            'Low stock threshold' => number_format($consumable->low_threshold).' units',
            'Unit cost' => $unitCost !== null ? 'Rp '.number_format($unitCost, 0, ',', '.') : '—',
            'Total stock value' => $unitCost !== null ? 'Rp '.number_format($unitCost * $consumable->quantity, 0, ',', '.') : '—',
        ];
    @endphp
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Consumable Details" :items="[['label' => 'Consumables', 'url' => route('consumables.index')]]" />
        @include('pages.consumables._feedback')
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    <div class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <i data-lucide="package" class="size-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="break-words text-lg font-semibold text-gray-900 dark:text-white">{{ $product?->name ?? 'Unknown product' }}</h2>
                            @include('pages.consumables._badge')
                        </div>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ implode(' · ', array_filter([$product?->category?->name, $product?->brand?->name, $product?->product_type])) }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('consumables.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="arrow-left" class="size-3.5"></i>Inventory</a>
                    <a href="{{ route('consumables.edit', $consumable) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="edit-3" class="size-3.5"></i>Edit</a>
                    <a href="{{ route('consumables.restock', $consumable) }}" class="{{ $consumable->isOutOfStock() ? 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50' : 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}"><i data-lucide="plus" class="size-3.5"></i>Restock</a>
                    @unless($consumable->isOutOfStock())
                        <a href="{{ route('consumables.checkout', $consumable) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="log-out" class="size-3.5"></i>Checkout</a>
                    @endunless
                </div>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-4 border-t border-gray-100 pt-3 sm:grid-cols-4 dark:border-gray-800">
                @foreach($stats as $name => $value)
                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $name }}</dt>
                        <dd class="mt-1 break-words text-sm font-semibold tabular-nums text-gray-900 dark:text-white">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            @if($consumable->notes)
                <p class="mt-3 whitespace-pre-line break-words text-xs text-gray-600 dark:text-gray-400"><strong>Storage notes</strong> · {{ $consumable->notes }}</p>
            @endif
        </div>
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-2 p-4">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Recent Transactions</h3>
                <a href="{{ route('consumable-transactions.index', ['consumable_id' => $consumable->id]) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">
                    View All Transactions <i data-lucide="arrow-right" class="size-3.5"></i>
                </a>
            </div>
            @include('pages.consumables._ledger', ['compact' => true])
        </div>
    </div>
@endsection
