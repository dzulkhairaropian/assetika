@extends('layouts.app', ['title' => 'Edit Brand'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Brand" :items="[['label' => 'Brands', 'url' => route('brands.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update manufacturer or vendor brand details for <strong class="text-gray-900 dark:text-white">{{ $brand->name }}</strong>.
            </p>
            <a href="{{ route('brands.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Brands
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('brands.update', $brand) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Brand Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="award" aria-hidden="true"></i>Brand Information</h2>
                        <p class="ui-meta mt-1">Manufacturer identity, brand code, and official portal</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Brand Code <span class="text-error-500">*</span>
                            </label>
                            <input id="code" type="text" name="code" value="{{ old('code', $brand->code) }}" placeholder="e.g. DELL / LNV / APPL" required
                                class="asset-input font-mono uppercase" />
                            @error('code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Brand Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $brand->name) }}" placeholder="e.g. Dell Technologies / Lenovo" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="website" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Official Website / Support URL
                            </label>
                            <input id="website" type="url" name="website" value="{{ old('website', $brand->website) }}" placeholder="https://www.dell.com"
                                class="asset-input" />
                            @error('website') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description & Warranty Notes
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Authorized distributor background, standard warranty terms, or notes..."
                                class="asset-input">{{ old('description', $brand->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Brand" :cancel="route('brands.index')" />
            </div>
        </form>
    </div>
@endsection
