@php
    $record = $editing ? $component : null;
    $qty = old('qty', $record?->qty ?? 1);
    $cost = old('purchase_cost', $record?->purchase_cost);
    $statusId = $editing ? ($record->status_id ?? collect($statusOpts)->firstWhere('text', $record->status)['id'] ?? null) : $readyStatus?->id;
    $cancel = $editing ? route('components.show', $record) : route('components.index');
@endphp
<form action="{{ $editing ? route('components.update', $record) : route('components.store') }}" method="POST"
      x-data="{ qty: @js($qty), cost: @js($cost) }" class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_360px]">
    @csrf
    @if($editing)
        @method('PUT')
    @endif
    <div class="min-w-0 space-y-4">
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 p-4 md:p-5">
            <h3 class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 text-sm font-semibold text-gray-900 dark:border-gray-800 dark:text-white">
                <i data-lucide="cpu" class="size-4 text-brand-500"></i>Component Identification
            </h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.searchable-select name="product_id" label="Product Model" :options="$productOpts" :selected="old('product_id', $record?->product_id)" placeholder="Select a product" :required="true" />
                @if($record?->assigned_asset_id)
                    <div class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                        <span>Status</span>
                        <p>Installed · <a href="{{ $cancel }}#assignment" class="text-brand-600 hover:underline dark:text-brand-400">View host assignment</a></p>
                    </div>
                @else
                    <x-form.searchable-select name="status_id" label="Status" :options="$statusOpts" :selected="old('status_id', $statusId)" placeholder="Select a status" />
                @endif
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Component Tag
                    <input name="component_tag" value="{{ old('component_tag', $record?->component_tag) }}" maxlength="255" placeholder="Generated if blank" class="font-mono h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                </label>
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Serial Number / Batch ID
                    <input name="serial" value="{{ old('serial', $record?->serial) }}" maxlength="255" class="font-mono h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                </label>
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Model / Specification
                    <input name="model_number" value="{{ old('model_number', $record?->model_number) }}" placeholder="e.g. DDR4 3200 MHz 16 GB" maxlength="255" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                </label>
                <x-form.searchable-select name="location_id" label="Storage Location" :options="$locationOpts" :selected="old('location_id', $record?->location_id)" placeholder="Select a location" />
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ $editing ? 'Quantity' : 'Units Purchased' }} *
                    <input type="number" name="qty" x-model.number="qty" value="{{ $qty }}" min="{{ $editing ? 0 : 1 }}" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                </label>
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Minimum Stock
                    <input type="number" name="min_qty" value="{{ old('min_qty', $record?->min_qty ?? 0) }}" min="0" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                </label>
                @unless($editing)
                    <p x-cloak x-show="qty > 1" class="text-xs leading-5 text-gray-600 sm:col-span-2 dark:text-gray-400">
                        A custom tag applies to the first unit. The other tags are generated automatically. Serial numbers receive suffixes such as -2 and -3.
                    </p>
                @endunless
                <label class="sm:col-span-2 block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Notes
                    <textarea name="notes" rows="2" placeholder="Compatibility or storage details" class="py-2 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">{{ old('notes', $record?->notes) }}</textarea>
                </label>
            </div>
        </section>
    </div>

    <div class="min-w-0 space-y-4 xl:sticky xl:top-24">
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3 p-4">
            <h3 class="flex items-center gap-2 border-b border-gray-100 pb-3 text-sm font-semibold text-gray-900 dark:border-gray-800 dark:text-white">
                <i data-lucide="receipt" class="size-4 text-brand-500"></i>Purchase & Warranty
            </h3>
            <x-form.searchable-select name="vendor_id" label="Vendor" :options="$vendorOpts" :selected="old('vendor_id', $record?->vendor_id)" placeholder="Select a vendor" />
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ $editing ? 'Unit Cost (Rp)' : 'Total Purchase Cost (Rp)' }}
                <input type="number" name="purchase_cost" value="{{ $cost }}" x-model.number="cost" step="0.01" min="0" placeholder="Optional" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
            </label>
            @unless($editing)
                <p x-show="qty > 1 && cost !== null && cost !== ''" x-cloak aria-live="polite" class="text-xs text-gray-600 dark:text-gray-300">
                    Rp <strong x-text="(cost / Math.max(1, qty)).toLocaleString('id-ID', { maximumFractionDigits: 2 })"></strong> per unit
                </p>
            @endunless
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Purchase Date
                <input type="date" name="purchase_date" value="{{ old('purchase_date', $record?->purchase_date?->toDateString()) }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Release / Installation Date
                <input type="date" name="release_date" value="{{ old('release_date', $record?->release_date?->toDateString()) }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Warranty (months)
                <input type="number" name="warranty_months" min="0" value="{{ old('warranty_months', $record?->warranty_months) }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
            </label>
        </section>
        <aside class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-2 p-4">
            <button type="submit" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="check" class="size-4"></i>{{ $editing ? 'Update Component' : 'Save Component' }}</button>
            @unless($editing)
                <button type="submit" name="create_another" value="1" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="plus" class="size-4"></i>Save & Add Another</button>
            @endunless
            <a href="{{ $cancel }}" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</a>
        </aside>
    </div>
</form>
