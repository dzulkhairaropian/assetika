@extends('layouts.app', ['title' => 'Edit Department'])

@section('content')
    @php
        $selectedCompanyId = old('company_id', $department->company_id);
    @endphp

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Department" :items="[['label' => 'Departments', 'url' => route('departments.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update department identity and operating company assignment for <strong class="text-gray-900 dark:text-white">{{ $department->name }}</strong>.
            </p>
            <a href="{{ route('departments.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Departments
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('departments.update', $department) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Department Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="building" aria-hidden="true"></i>Department Information</h2>
                        <p class="ui-meta mt-1">Department identity code, title, and holding company assignment</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Department Code <span class="text-error-500">*</span>
                            </label>
                            <input id="code" type="text" name="code" value="{{ old('code', $department->code) }}" placeholder="e.g. IT / FIN / HRGA" required
                                class="asset-input font-mono uppercase" />
                            @error('code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Department Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $department->name) }}" placeholder="e.g. Information Technology" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <x-form.searchable-select name="company_id" label="Operating Company" :options="$companyOpts" :selected="$selectedCompanyId" placeholder="Select Company" required="true" input-class="asset-input" />
                            @error('company_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description & Scope
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Department responsibilities or operational scope..."
                                class="asset-input">{{ old('description', $department->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Department" :cancel="route('departments.index')" />
            </div>
        </form>
    </div>
@endsection
