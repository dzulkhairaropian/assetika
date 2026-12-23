@extends('layouts.app', ['title' => 'Edit Location'])

@section('content')
    @php
        $selectedCompanyId = old('company_id', $location->company_id);
    @endphp

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Location" :items="[['label' => 'Locations', 'url' => route('locations.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update site address and company assignment for <strong class="text-gray-900 dark:text-white">{{ $location->name }}</strong>.
            </p>
            <a href="{{ route('locations.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Locations
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('locations.update', $location) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Location Details --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="map-pin" aria-hidden="true"></i>Location Information</h2>
                        <p class="ui-meta mt-1">Site title, physical building, and company association</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Location Name / Room <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $location->name) }}" placeholder="e.g. Head Office - Lantai 2 / Warehouse A" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select name="company_id" label="Operating Company" :options="$companyOpts" :selected="$selectedCompanyId" placeholder="Select Company" required="true" input-class="asset-input" />
                            @error('company_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Address & Description
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Full street address, building tower, or directions..."
                                class="asset-input">{{ old('description', $location->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Location" :cancel="route('locations.index')" />
            </div>
        </form>
    </div>
@endsection
