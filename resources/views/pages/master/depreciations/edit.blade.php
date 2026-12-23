@extends('layouts.app', ['title' => 'Edit Depreciation'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Depreciation" :items="[['label' => 'Depreciations', 'url' => route('depreciations.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update amortization duration and depreciation parameters for <strong class="text-gray-900 dark:text-white">{{ $depreciation->name }}</strong>.
            </p>
            <a href="{{ route('depreciations.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Depreciations
            </a>
        </div>

        @if(session('success')) <x-ui.alert variant="success" message="{{ session('success') }}" /> @endif
        @if(session('error')) <x-ui.alert variant="error" message="{{ session('error') }}" /> @endif

        <form action="{{ route('depreciations.update', $depreciation) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Profile Details --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="trending-down" aria-hidden="true"></i>Depreciation Profile</h2>
                        <p class="ui-meta mt-1">Rule definition and amortization duration schedule</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Profile Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $depreciation->name) }}" placeholder="e.g. 4 Years Straight Line (48 Months)" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="months" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Duration in Months <span class="text-error-500">*</span>
                            </label>
                            <input id="months" type="number" name="months" value="{{ old('months', $depreciation->months) }}" min="1" max="600" required
                                class="asset-input" />
                            @error('months') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Depreciation" :cancel="route('depreciations.index')" />
            </div>
        </form>
    </div>
@endsection
