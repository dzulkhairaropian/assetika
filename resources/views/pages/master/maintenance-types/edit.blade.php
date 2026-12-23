@extends('layouts.app', ['title' => 'Edit Maintenance Type'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Maintenance Type" :items="[['label' => 'Maintenance Types', 'url' => route('maintenance-types.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update maintenance category details for <strong class="text-gray-900 dark:text-white">{{ $maintenanceType->name }}</strong>.
            </p>
            <a href="{{ route('maintenance-types.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Types
            </a>
        </div>

        @if(session('success')) <x-ui.alert variant="success" message="{{ session('success') }}" /> @endif
        @if(session('error')) <x-ui.alert variant="error" message="{{ session('error') }}" /> @endif

        <form action="{{ route('maintenance-types.update', $maintenanceType) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="wrench" aria-hidden="true"></i>Maintenance Type Profile</h2>
                        <p class="ui-meta mt-1">Service categorization name, operational scope, and default flags</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Type Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $maintenanceType->name) }}" placeholder="e.g. Hardware Repair / Calibration" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Description</label>
                            <input id="description" type="text" name="description" value="{{ old('description', $maintenanceType->description) }}" placeholder="Brief summary of maintenance activities"
                                class="asset-input" />
                        </div>

                        <div class="lg:col-span-2">
                            <label class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-400 cursor-pointer">
                                <input type="checkbox" name="is_default" value="1" {{ old('is_default', $maintenanceType->is_default) ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                                <span>Default maintenance type for newly logged repair tickets</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Type" :cancel="route('maintenance-types.index')" />
            </div>
        </form>
    </div>
@endsection
