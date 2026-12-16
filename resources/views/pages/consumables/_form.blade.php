<form action="{{ $editing ? route('consumables.update', $consumable) : route('consumables.store') }}" method="POST"
      class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_360px]"
      x-data="{
          stock: @js(old('quantity', $consumable->quantity ?? 0)),
          minimum: @js(old('low_threshold', $consumable->low_threshold ?? 5)),
          cost: @js(old('purchase_cost', $consumable->purchase_cost ?? ''))
      }">
    @csrf
    @if($editing)
        @method('PUT')
    @endif
    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 p-4 md:p-5">
        <h3 class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 text-sm font-semibold text-gray-900 dark:border-gray-800 dark:text-white">
            <i data-lucide="package" class="size-4 text-brand-500"></i>Product & Stock
        </h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-form.searchable-select name="product_id" label="Product" :options="$productOpts" :selected="old('product_id', $consumable->product_id ?? null)" placeholder="Select a product" :required="true" />
            </div>
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ $editing ? 'Current Stock' : 'Opening Stock' }} *
                <input type="number" name="quantity" min="0" x-model.number="stock" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Low Stock Threshold *
                <input type="number" name="low_threshold" min="0" x-model.number="minimum" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Unit Cost (Rp)
                <input type="number" name="purchase_cost" step="0.01" min="0" x-model.number="cost" placeholder="Optional" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
            </label>
            <div class="self-end pb-1 text-xs text-gray-600 dark:text-gray-400" aria-live="polite">
                <p x-text="Number(stock) === 0 ? 'Out of stock' : Number(stock) <= Number(minimum) ? 'Low stock' : 'In stock'" class="font-semibold text-gray-900 dark:text-white"></p>
                <p x-show="cost !== '' && cost !== null">Total value <span x-text="'Rp ' + (stock * cost).toLocaleString('id-ID')"></span></p>
            </div>
            <label class="sm:col-span-2 block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Storage Notes
                <textarea name="notes" rows="3" placeholder="Location, compatibility or reorder notes" class="py-2 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">{{ old('notes', $consumable->notes ?? '') }}</textarea>
            </label>
        </div>
    </section>
    <aside class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3 p-4 xl:sticky xl:top-24">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Actions</h3>
        @if($editing)
            <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">
                For a recorded stock movement, use <a class="text-brand-600 underline dark:text-brand-400" href="{{ route('consumables.restock', $consumable) }}">Restock</a>
                @unless($consumable->isOutOfStock()) or <a class="text-brand-600 underline dark:text-brand-400" href="{{ route('consumables.checkout', $consumable) }}">Checkout</a> @endunless
                instead of editing the balance.
            </p>
        @endif
        <button type="submit" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="check" class="size-4"></i>{{ $editing ? 'Update Consumable' : 'Save Consumable' }}</button>
        @unless($editing)
            <button type="submit" name="create_another" value="1" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Save & Add Another</button>
        @endunless
        <a href="{{ route('consumables.index') }}" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</a>
    </aside>
</form>
