@extends('layouts.app', ['title' => 'Edit Operating System'])

@section('content')
    @php
        $selectedBrandId = old('brand_id', $operatingSystem->brand_id);
    @endphp

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Operating System" :items="[['label' => 'Operating Systems', 'url' => route('operating-systems.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update operating system edition and developer brand for <strong class="text-gray-900 dark:text-white">{{ $operatingSystem->name }}</strong>.
            </p>
            <a href="{{ route('operating-systems.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to OS List
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('operating-systems.update', $operatingSystem) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: OS Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="terminal" aria-hidden="true"></i>OS Platform Details</h2>
                        <p class="ui-meta mt-1">Operating system title, developer brand, and compatibility</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                OS Name / Edition <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $operatingSystem->name) }}" placeholder="e.g. Windows 11 Pro / macOS Sonoma / Ubuntu 24.04 LTS" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select name="brand_id" label="Developer Brand" :options="$brandOpts" :selected="$selectedBrandId" placeholder="Select Brand" required="true" input-class="asset-input" />
                            @error('brand_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description & Release Notes
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Architecture (x86_64/ARM), LTS support lifetime, or internal standard..."
                                class="asset-input">{{ old('description', $operatingSystem->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Operating System" :cancel="route('operating-systems.index')" />
            </div>
        </form>
    </div>
@endsection
