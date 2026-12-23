@extends('layouts.app', ['title' => 'Create Master Category'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Create Master Category" :items="[['label' => 'Master Categories', 'url' => route('master-categories.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Add a new top-level catalog group for asset and equipment categories.
            </p>
            <a href="{{ route('master-categories.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Master Categories
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('master-categories.store') }}" method="POST" class="asset-form">
            @csrf

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Master Category Details --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="layers" aria-hidden="true"></i>Master Category Group</h2>
                        <p class="ui-meta mt-1">Top-level classification name and description</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div class="lg:col-span-2">
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Master Category Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. IT Asset / General Affairs / Consumable" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Category group definition or scope..."
                                class="asset-input">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Save Master Category" :cancel="route('master-categories.index')" :another="true" />
            </div>
        </form>
    </div>
@endsection
