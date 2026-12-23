@extends('layouts.app', ['title' => 'Products'])

@section('content')
    <div class="space-y-4" x-data="{
        selectedItems: [],
        selectAll: false,
        toggleAll() {
            this.selectAll = !this.selectAll;
            if (this.selectAll) {
                this.selectedItems = Array.from(document.querySelectorAll('.row-checkbox')).map(el => Number(el.value));
            } else {
                this.selectedItems = [];
            }
        },
        toggleItem(id) {
            if (this.selectedItems.includes(id)) {
                this.selectedItems = this.selectedItems.filter(i => i !== id);
            } else {
                this.selectedItems.push(id);
            }
            this.selectAll = this.selectedItems.length === document.querySelectorAll('.row-checkbox').length;
        }
    }">
        <x-common.page-breadcrumb pageTitle="Products" />

        <p class="-mt-3 ui-muted">
            Manage product models and specifications for your asset catalog.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        {{-- Bulk Delete Form --}}
        <form id="bulkDeleteForm" action="{{ route('products.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <template x-for="id in selectedItems" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
        </form>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedItems.length > 0"
            x-transition
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 p-3 shadow-xs dark:border-brand-900/50 dark:bg-brand-950/40"
            style="display: none;">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
                <span class="text-xs font-semibold text-brand-700 dark:text-brand-400">
                    <span x-text="selectedItems.length"></span> products selected.
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="if (confirm('Are you sure you want to delete the selected products?')) { document.getElementById('bulkDeleteForm').submit(); }"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-rose-700 transition">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Delete Selected
                </button>
            </div>
        </div>

        {{-- Main Table Container (Exact Asset Index Layout) --}}
        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search products, models"
                :filter-keys="['brand_id', 'category_id']" :selectable="$products->isNotEmpty()">
                <x-slot:actions>
                    <a href="{{ route('products.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Product</a>
                </x-slot:actions>
                <x-slot:summary><span class="ui-meta tabular-nums max-sm:hidden">{{ number_format($products->total()) }} {{ Str::plural('record', $products->total()) }}</span></x-slot:summary>
                <x-form.searchable-select name="brand_id" label="Brand" :options="$brands->map(fn($b) => ['id' => $b->id, 'text' => $b->name])->toArray()" :selected="request('brand_id')" placeholder="All Brands" input-class="asset-input" />
                <x-form.searchable-select name="category_id" label="Category" :options="$categories->map(fn($c) => ['id' => $c->id, 'text' => $c->name])->toArray()" :selected="request('category_id')" placeholder="All Categories" input-class="asset-input" />
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($products->isEmpty())></th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Product Model Name</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Brand</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Category</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Model / Type Code</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Master Category</th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($products as $product)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition-colors duration-150" :aria-selected="selectedItems.includes({{ $product->id }})">
                                <td class="asset-pick text-center"><input type="checkbox" value="{{ $product->id }}" class="row-checkbox asset-select" :checked="selectedItems.includes({{ $product->id }})" @click="toggleItem({{ $product->id }})" aria-label="Select record {{ $product->id }}"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $product->name }}</span>
                                    @if($product->description)
                                        <span class="block text-theme-xs text-gray-400 truncate max-w-xs">{{ $product->description }}</span>
                                    @endif
                                </td>
                                <td class="text-gray-800 dark:text-gray-200 font-medium" data-label="Brand">
                                    {{ optional($product->brand)->name ?? '—' }}
                                </td>
                                <td data-label="Category">
                                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-theme-xs font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                        {{ optional($product->category)->name ?? 'General' }}
                                    </span>
                                </td>
                                <td class="font-mono text-gray-600 dark:text-gray-400" data-label="Model / Type Code">
                                    {{ $product->product_type ?: '—' }}
                                </td>
                                <td class="text-gray-600 dark:text-gray-400" data-label="Master Category">
                                    {{ optional($product->masterCategory)->name ?? '—' }}
                                </td>
                                <td class="asset-wide ui-directory-actions text-end">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('products.edit', $product) }}"
                                           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-gray-200 bg-white text-gray-500 shadow-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition"
                                           title="Edit Product">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" title="No products yet"
                                description="Add a product model to your inventory catalog."
                                action-label="Add Product" :action-href="route('products.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$products" :sizes="[10, 25, 50, 100]" />
        </div>
    </div>
@endsection
