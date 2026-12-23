@extends('layouts.app', ['title' => 'Edit Group'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Group" :items="[['label' => 'Groups', 'url' => route('groups.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update corporate holding structure, affiliated companies, or logo for <strong class="text-gray-900 dark:text-white">{{ $group->name }}</strong>.
            </p>
            <a href="{{ route('groups.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Groups
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('groups.update', $group) }}" method="POST" enctype="multipart/form-data" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Holding Details --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="layers" aria-hidden="true"></i>Holding Group Profile</h2>
                        <p class="ui-meta mt-1">Corporate group identity, code, and affiliated companies</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Group Code
                            </label>
                            <input id="code" type="text" name="code" value="{{ old('code', $group->code) }}" placeholder="e.g. G-HOLDING"
                                class="asset-input font-mono uppercase" />
                            @error('code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Group Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $group->name) }}" placeholder="e.g. Duta Bangsa Group" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="description" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Description & Charter
                            </label>
                            <textarea id="description" name="description" rows="3" placeholder="Holding structure or business group profile..."
                                class="asset-input">{{ old('description', $group->description) }}</textarea>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="mb-2 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Affiliated Operating Companies
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto rounded-xl border border-gray-200 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-950">
                                @forelse($companies as $company)
                                    <label class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white dark:hover:bg-gray-900 cursor-pointer text-xs transition">
                                        <input type="checkbox" name="company_ids[]" value="{{ $company->id }}"
                                            class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900"
                                            {{ in_array($company->id, old('company_ids', $group->companies->pluck('id')->toArray())) ? 'checked' : '' }}>
                                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $company->name }}</span>
                                        <span class="text-theme-xs text-gray-400 font-mono">({{ $company->code }})</span>
                                    </label>
                                @empty
                                    <p class="text-xs text-gray-400 p-2">No companies available.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions & Logo --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Group" :cancel="route('groups.index')" />

                <div class="asset-panel">
                    <div class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <i data-lucide="image" class="w-4 h-4 text-brand-500"></i>
                        <h3 class="asset-heading">Group Logo</h3>
                    </div>

                    @if($group->logo)
                        <div class="mb-3 flex items-center justify-center p-3 rounded-xl bg-gray-50 dark:bg-gray-950 border border-gray-100 dark:border-gray-800">
                            <img src="{{ Storage::url($group->logo) }}" alt="{{ $group->name }}" class="h-10 w-auto object-contain">
                        </div>
                    @endif

                    <div>
                        <input type="file" name="logo" accept="image/*"
                            class="block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-950/30 dark:file:text-brand-400" />
                        @error('logo') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
