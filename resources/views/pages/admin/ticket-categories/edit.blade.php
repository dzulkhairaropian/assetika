@extends('layouts.app', ['title' => 'Edit Ticket Category'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Ticket Category" :items="[['label' => 'Ticket Categories', 'url' => route('admin.ticket-categories.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update ITSM ticket category classification details for <strong class="text-gray-900 dark:text-white">{{ $category->name }}</strong>.
            </p>
            <a href="{{ route('admin.ticket-categories.index') }}"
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

        <form action="{{ route('admin.ticket-categories.update', $category) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Category Details --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="folder" aria-hidden="true"></i>Ticket Category Profile</h2>
                        <p class="ui-meta mt-1">ITSM classification code, title, and routing description</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Category Code <span class="text-theme-xs text-gray-400 font-normal">(Auto-generated if empty)</span>
                            </label>
                            <input id="code" type="text" name="code" value="{{ old('code', $category->code) }}" placeholder="e.g. HW / SW / NET"
                                class="asset-input font-mono uppercase" />
                            @error('code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Category Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" placeholder="e.g. Hardware Fault / Network Issue" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description & Scope
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Category definition or routing notes..."
                                class="asset-input">{{ old('description', $category->description) }}</textarea>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Category Active for Ticket Submissions</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Category" :cancel="route('admin.ticket-categories.index')" />
            </div>
        </form>
    </div>
@endsection
