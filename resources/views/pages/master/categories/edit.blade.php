@extends('layouts.app', ['title' => 'Edit Category'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Category" :items="[['label' => 'Categories', 'url' => route('categories.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update code, name, device classification, or master category group for <strong class="text-gray-900 dark:text-white">{{ $category->name }}</strong>.
            </p>
            <a href="{{ route('categories.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Categories
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('categories.update', $category) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: General Category Details --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="folder" aria-hidden="true"></i>Category Information</h2>
                        <p class="ui-meta mt-1">Code prefix, title, and master classification</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Category Code Prefix <span class="text-error-500">*</span>
                            </label>
                            <input id="code" type="text" name="code" value="{{ old('code', $category->code) }}" placeholder="e.g. LAP / DSK / MON" required
                                class="asset-input font-mono uppercase" />
                            @error('code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Category Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" placeholder="e.g. Laptop / Workstation" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Master Category Group <span class="text-error-500">*</span>
                            </label>
                            <div x-data="{ selectedId: '{{ old('master_category_id', $category->master_category_id) }}' }">
                                <input type="hidden" name="master_category_id" :value="selectedId" required />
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
                            @error('master_category_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="device_type" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Device Type Classification
                            </label>
                            <select id="device_type" name="device_type"
                                class="asset-input">
                                <option value="other" {{ old('device_type', $category->device_type ?? 'other') === 'other' ? 'selected' : '' }}>General Hardware / Other</option>
                                <option value="laptop" {{ old('device_type', $category->device_type) === 'laptop' ? 'selected' : '' }}>Laptop / Notebook</option>
                                <option value="desktop" {{ old('device_type', $category->device_type) === 'desktop' ? 'selected' : '' }}>Desktop / Workstation</option>
                                <option value="display" {{ old('device_type', $category->device_type) === 'display' ? 'selected' : '' }}>Display / Monitor</option>
                                <option value="infrastructure" {{ old('device_type', $category->device_type) === 'infrastructure' ? 'selected' : '' }}>Server & Network Equipment</option>
                                <option value="mobile" {{ old('device_type', $category->device_type) === 'mobile' ? 'selected' : '' }}>Mobile & Tablet</option>
                                <option value="peripheral" {{ old('device_type', $category->device_type) === 'peripheral' ? 'selected' : '' }}>Peripheral / Accessory</option>
                            </select>
                        </div>

                        <div>
                            <label for="useful_life_years" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Target Useful Life Cycle (Years)
                            </label>
                            <input id="useful_life_years" type="number" name="useful_life_years" value="{{ old('useful_life_years', $category->useful_life_years ?? 4) }}" min="1" max="30"
                                class="asset-input" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Category" :cancel="route('categories.index')" />
            </div>
        </form>
    </div>
@endsection
