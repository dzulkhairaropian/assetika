@extends('layouts.app', ['title' => 'Edit Position'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Position" :items="[['label' => 'Positions', 'url' => route('positions.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update position designation and title details for <strong class="text-gray-900 dark:text-white">{{ $position->name }}</strong>.
            </p>
            <a href="{{ route('positions.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Positions
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('positions.update', $position) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Position Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="award" aria-hidden="true"></i>Job Position Profile</h2>
                        <p class="ui-meta mt-1">Position designation code, title, and role description</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Position Code <span class="text-error-500">*</span>
                            </label>
                            <input id="code" type="text" name="code" value="{{ old('code', $position->code) }}" placeholder="e.g. MGR / STF / DEV" required
                                class="asset-input font-mono uppercase" />
                            @error('code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Position Title Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $position->name) }}" placeholder="e.g. IT Operations Manager" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description & Role Scope
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Job description, level band, or scope..."
                                class="asset-input">{{ old('description', $position->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Position" :cancel="route('positions.index')" />
            </div>
        </form>
    </div>
@endsection
