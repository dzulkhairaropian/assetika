@extends('layouts.app', ['title' => 'Edit Status'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Status" :items="[['label' => 'Asset Statuses', 'url' => route('statuses.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update status title, master category group, or badge display color for <strong class="text-gray-900 dark:text-white">{{ $status->name }}</strong>.
            </p>
            <a href="{{ route('statuses.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Statuses
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('statuses.update', $status) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Status Profile --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="activity" aria-hidden="true"></i>Status Configuration</h2>
                        <p class="ui-meta mt-1">Lifecycle title, master group, and icon display</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div class="lg:col-span-2">
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Status Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $status->name) }}" placeholder="e.g. Ready to Deploy / In Service / Retired" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Master Category Group <span class="text-error-500">*</span>
                            </label>
                            <div x-data="{ selectedId: '{{ old('master_category_id', $status->master_category_id) }}' }">
                                <input type="hidden" name="master_category_id" :value="selectedId" required />
                                <div class="flex flex-wrap gap-1.5 pt-0.5">
                                    @foreach($masterCategories as $master)
                                        <button type="button" @click="selectedId = '{{ $master->id }}'"
                                            :class="selectedId == '{{ $master->id }}' ? 'bg-brand-500 text-white shadow-xs font-semibold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                                            class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs transition">
                                            {{ $master->name }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            @error('master_category_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Icon Name (Lucide Icons)
                            </label>
                            <input type="text" id="status-icon" name="icon" value="{{ old('icon', $status->icon) }}" placeholder="e.g. circle-check / wrench / trash-2"
                                class="asset-input font-mono" />
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach(['circle-check', 'circle-x', 'circle-alert', 'triangle-alert', 'wrench', 'trash-2', 'archive', 'rotate-ccw', 'monitor', 'laptop', 'shield-check', 'user-check'] as $iconName)
                                    <button type="button" onclick="document.getElementById('status-icon').value = '{{ $iconName }}'"
                                        class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-theme-xs font-mono text-gray-600 hover:bg-brand-50 hover:text-brand-600 hover:border-brand-200 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition">
                                        <i data-lucide="{{ $iconName }}" class="w-3 h-3"></i>
                                        {{ $iconName }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions & Badge Color --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Status" :cancel="route('statuses.index')" />

                {{-- Color Theme Card --}}
                <div class="asset-panel">
                    <div class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <i data-lucide="palette" class="w-4 h-4 text-brand-500"></i>
                        <h3 class="asset-heading">Badge Theme Color</h3>
                    </div>

                    <div x-data="{ selectedColor: '{{ old('color', $status->color ?? 'success') }}' }" class="space-y-3">
                        <input type="hidden" name="color" :value="selectedColor" />
                        <div class="grid grid-cols-2 gap-2">
                            @foreach([
                                ['key' => 'success', 'label' => 'Success (Green)', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                ['key' => 'primary', 'label' => 'Primary (Brand)', 'badge' => 'bg-brand-50 text-brand-700 border-brand-200'],
                                ['key' => 'warning', 'label' => 'Warning (Amber)', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                ['key' => 'danger',  'label' => 'Danger (Red)',    'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
                                ['key' => 'info',    'label' => 'Info (Blue)',     'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
                                ['key' => 'gray',    'label' => 'Gray (Neutral)',  'badge' => 'bg-gray-100 text-gray-700 border-gray-200'],
                            ] as $c)
                                <button type="button" @click="selectedColor = '{{ $c['key'] }}'"
                                    :class="selectedColor === '{{ $c['key'] }}' ? 'ring-2 ring-brand-500 ring-offset-1 font-bold' : 'opacity-80 hover:opacity-100'"
                                    class="flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs transition {{ $c['badge'] }}">
                                    <span class="h-2 w-2 rounded-full bg-current"></span>
                                    <span>{{ $c['key'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
