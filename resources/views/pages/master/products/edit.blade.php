@extends('layouts.app', ['title' => 'Edit Product'])

@section('content')
    @php
        $selectedBrandId = old('brand_id', $product->brand_id);
        $selectedCategoryId = old('category_id', $product->category_id);
    @endphp

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Product" :items="[['label' => 'Products', 'url' => route('products.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update catalog model information for <strong class="text-gray-900 dark:text-white">{{ $product->name }}</strong>.
            </p>
            <a href="{{ route('products.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Products
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('products.update', $product) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: General Product Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="package" aria-hidden="true"></i>Product Catalog Specification</h2>
                        <p class="ui-meta mt-1">Model name, hardware brand, subcategory, and master categorization</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div class="lg:col-span-2">
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Product Model Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" placeholder="e.g. ThinkPad L14 Gen 4 / Latitude 3410" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select name="brand_id" label="Manufacturer / Brand" :options="$brandOpts" :selected="$selectedBrandId" placeholder="Select Brand" input-class="asset-input" />
                            @error('brand_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select name="category_id" label="Asset Category" :options="$categoryOpts" :selected="$selectedCategoryId" placeholder="Select Category" input-class="asset-input" />
                            @error('category_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="product_type" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Model Number / Type Code
                            </label>
                            <input id="product_type" type="text" name="product_type" value="{{ old('product_type', $product->product_type) }}" placeholder="e.g. 21H10034ID / A2941"
                                class="asset-input font-mono" />
                            @error('product_type') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Master Category Group
                            </label>
                            <div x-data="{ selectedId: '{{ old('master_category_id', $product->master_category_id) }}' }">
                                <input type="hidden" name="master_category_id" :value="selectedId" />
                                <div class="flex flex-wrap gap-1.5 pt-0.5">
                                    @foreach($masterCategories as $master)
                                        <button type="button" @click="selectedId = '{{ $master->id }}'"
                                            :class="selectedId == '{{ $master->id }}' ? 'bg-brand-500 text-white shadow-xs font-semibold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                                            class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs transition">
                                            {{ $master->name }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description & Technical Notes
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="General model description, standard factory specs, or notes..."
                                class="asset-input">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Product" :cancel="route('products.index')" />
            </div>
        </form>
    </div>
@endsection
