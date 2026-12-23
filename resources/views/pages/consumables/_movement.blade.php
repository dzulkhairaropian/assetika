@php
    $target = $bulk ? route('consumables.process-bulk-checkout') : route($restock ? 'consumables.restock' : 'consumables.checkout', $consumable);
    $items = $bulk ? $consumables : [$consumable];
@endphp
<form action="{{ $target }}" method="POST" enctype="multipart/form-data" class="asset-form">
    @csrf
    <section class="asset-surface  min-w-0 p-4 md:p-5">
        <h3 class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 text-sm font-semibold text-gray-900 dark:border-gray-800 dark:text-white">
            <i data-lucide="{{ $restock ? 'package-plus' : 'log-out' }}" class="size-4 text-brand-500"></i>
            {{ $restock ? 'Stock Intake' : 'Checkout Details' }}
        </h3>
        <div class="grid gap-4 sm:grid-cols-2">
            @if($restock)
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Unit Cost (Rp)
                    <input type="number" name="unit_cost" min="0" step="0.01" value="{{ old('unit_cost') }}" placeholder="Current cost {{ number_format($consumable->purchase_cost ?? 0, 0, ',', '.') }}" class="asset-input">
                </label>
            @else
                <x-form.searchable-select name="checked_out_to_user_id" label="Recipient" :options="$userOpts" :selected="old('checked_out_to_user_id')" placeholder="Select a user" :required="true" input-class="asset-input" />
            @endif
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Transaction Date *
                <input type="date" name="transaction_date" value="{{ old('transaction_date', today()->toDateString()) }}" required class="asset-input">
            </label>
            <div class="overflow-x-auto sm:col-span-2">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th class="text-right" scope="col">Available</th>
                            <th scope="col">{{ $restock ? 'Add' : 'Issue' }} *</th>
                            <th class="text-right" scope="col">After</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($items as $item)
                            @php $field = $bulk ? 'quantities.'.$item->id : 'quantity'; @endphp
                            <tr x-data="{
                                    qty: @js(old($field, 1)),
                                    get balance() { return {{ $item->quantity }} {{ $restock ? '+' : '-' }} Number(this.qty) }
                                }" class="">
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 min-w-32">
                                    <label for="qty-{{ $item->id }}" class="font-semibold">{{ $item->product?->name ?? 'Unknown product' }}</label>
                                    <p class="text-theme-xs text-gray-500 dark:text-gray-400">{{ implode(' · ', array_filter([$item->product?->brand?->name, $item->product?->product_type])) }}</p>
                                </td>
                                <td class="text-right tabular-nums" data-label="Available">{{ number_format($item->quantity) }}</td>
                                <td class="w-28 min-w-24" data-label="{{ $restock ? 'Add' : 'Issue' }} *">
                                    <input id="qty-{{ $item->id }}" type="number" name="{{ $bulk ? 'quantities['.$item->id.']' : 'quantity' }}" min="1" required
                                           @unless($restock) max="{{ $item->quantity }}" @endunless
                                           x-model.number="qty" value="{{ old($field, 1) }}" class="asset-input">
                                    @error($field)<p class="mt-1 text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                </td>
                                <td aria-live="polite" class="min-w-20 text-right tabular-nums" data-label="After">
                                    <strong x-text="balance < 0 ? 'Insufficient' : balance.toLocaleString()"></strong>
                                    <p class="text-theme-xs text-amber-800 dark:text-amber-300" x-show="balance >= 0 && balance <= {{ (int) $item->low_threshold }}" x-cloak
                                       x-text="balance === 0 ? 'Out of stock' : 'Low stock'"></p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <label class="sm:col-span-2 block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Notes
                <textarea name="notes" rows="2" class="asset-input">{{ old('notes') }}</textarea>
            </label>
        </div>
    </section>
    <aside class="asset-surface  min-w-0 space-y-3 p-4 xl:sticky xl:top-24">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $restock ? 'Receipt' : 'Handover' }} & Actions</h3>
        <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Evidence (optional)
            <input type="file" name="evidence" accept=".png,.jpg,.jpeg,.pdf" class="block w-full text-xs file:mr-2 file:rounded-md file:bg-gray-100 file:px-3 file:py-2 dark:file:bg-gray-800 dark:file:text-white">
            <span class="block font-normal text-gray-500 dark:text-gray-400">PNG, JPG or PDF up to 2 MB</span>
        </label>
        <button type="submit" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="check" class="size-4"></i>{{ $restock ? 'Confirm Restock' : 'Confirm Checkout' }}</button>
        <a href="{{ route('consumables.index') }}" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</a>
    </aside>
</form>
