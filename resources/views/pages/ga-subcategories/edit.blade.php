@extends('layouts.app', ['title' => 'Edit GA Subcategory'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit GA Subcategory" :items="[['label' => 'GA Subcategories', 'url' => route('ga-subcategories.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update parent category mapping or subcategory title for <strong class="text-gray-900 dark:text-white">{{ $subcategory->name }}</strong>.
            </p>
            <a href="{{ route('ga-subcategories.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to GA Subcategories
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('ga-subcategories.update', $subcategory) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Subcategory Details --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="tag" aria-hidden="true"></i>GA Subcategory Profile</h2>
                        <p class="ui-meta mt-1">Specific item grouping and parent category classification</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div class="lg:col-span-2">
                            <x-form.searchable-select
                                name="category_id"
                                label="Parent GA Category"
                                :options="$categories->map(fn($c) => ['id' => $c->id, 'text' => $c->name])->toArray()"
                                :selected="old('category_id', $subcategory->category_id)"
                                placeholder="Select Parent Category"
                                required="true" input-class="asset-input" />
                            @error('category_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Subcategory Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $subcategory->name) }}" placeholder="e.g. Kendaraan Operasional / Air Conditioner / Meja Rapat" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Subcategory" :cancel="route('ga-subcategories.index')" />
            </div>
        </form>
    </div>
@endsection
