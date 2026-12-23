@extends('layouts.app', ['title' => 'Edit GA Asset Category'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit GA Asset Category" :items="[['label' => 'GA Categories', 'url' => route('ga-categories.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update General Affairs category details and depreciation rules for <strong class="text-gray-900 dark:text-white">{{ $category->name }}</strong>.
            </p>
            <a href="{{ route('ga-categories.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to GA Categories
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('ga-categories.update', $category) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Category Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="folder" aria-hidden="true"></i>General Affairs Category Details</h2>
                        <p class="ui-meta mt-1">Category name, code prefix, and accounting depreciation rule</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Category Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" placeholder="e.g. Kendaraan Dinas / Gedung & Kantor" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="code_prefix" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Code Prefix <span class="text-error-500">*</span>
                            </label>
                            <input id="code_prefix" type="text" name="code_prefix" value="{{ old('code_prefix', $category->code_prefix) }}" placeholder="e.g. VEH / BLD / OFF" required
                                class="asset-input font-mono uppercase" />
                            @error('code_prefix') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="depreciation_method" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Depreciation Method <span class="text-error-500">*</span>
                            </label>
                            <select id="depreciation_method" name="depreciation_method" required
                                class="asset-input">
                                <option value="straight_line" {{ old('depreciation_method', $category->depreciation_method) == 'straight_line' ? 'selected' : '' }}>Straight Line Method</option>
                                <option value="double_declining" {{ old('depreciation_method', $category->depreciation_method) == 'double_declining' ? 'selected' : '' }}>Double Declining Balance</option>
                                <option value="sum_of_years_digits" {{ old('depreciation_method', $category->depreciation_method) == 'sum_of_years_digits' ? 'selected' : '' }}>Sum of Years Digits</option>
                            </select>
                        </div>

                        <div>
                            <label for="useful_life_years" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Useful Life (Years) <span class="text-error-500">*</span>
                            </label>
                            <input id="useful_life_years" type="number" name="useful_life_years" value="{{ old('useful_life_years', $category->useful_life_years) }}" min="1" required
                                class="asset-input" />
                            @error('useful_life_years') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Category" :cancel="route('ga-categories.index')" />
            </div>
        </form>
    </div>
@endsection
