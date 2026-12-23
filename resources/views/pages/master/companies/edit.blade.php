@extends('layouts.app', ['title' => 'Edit Company'])

@section('content')
    @php
        $selectedGroupId = old('group_id', $company->group_id);
    @endphp

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Company" :items="[['label' => 'Companies', 'url' => route('companies.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update corporate details, holding assignment, and logo for <strong class="text-gray-900 dark:text-white">{{ $company->name }}</strong>.
            </p>
            <a href="{{ route('companies.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Companies
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('companies.update', $company) }}" method="POST" enctype="multipart/form-data" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Corporate Identity --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="briefcase" aria-hidden="true"></i>Corporate Identity</h2>
                        <p class="ui-meta mt-1">Company legal entity, tag prefix, and corporate contact</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Company Code <span class="text-error-500">*</span>
                            </label>
                            <input id="code" type="text" name="code" value="{{ old('code', $company->code) }}" placeholder="e.g. DB / PTX" required
                                class="asset-input font-mono uppercase" />
                            @error('code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Company Legal Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $company->name) }}" placeholder="e.g. PT Duta Bangsa Perkasa" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="lg:col-span-2">
                            <x-form.searchable-select name="group_id" label="Holding / Corporate Group (Optional)" :options="$groupOpts" :selected="$selectedGroupId" placeholder="Select Group (Optional)" input-class="asset-input" />
                        </div>

                        <div>
                            <label for="email" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Official Email
                            </label>
                            <input id="email" type="email" name="email" value="{{ old('email', $company->email) }}" placeholder="contact@company.com"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="phone" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Phone Number
                            </label>
                            <input id="phone" type="text" name="phone" value="{{ old('phone', $company->phone) }}" placeholder="+62 21 1234567"
                                class="asset-input" />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="address" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Registered Office Address
                            </label>
                            <textarea id="address" name="address" rows="3" placeholder="Full registered corporate address..."
                                class="asset-input">{{ old('address', $company->address) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions & Logo --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Company" :cancel="route('companies.index')" />

                {{-- Logo Card --}}
                <div class="asset-panel">
                    <div class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <i data-lucide="image" class="w-4 h-4 text-brand-500"></i>
                        <h3 class="asset-heading">Brand Logo</h3>
                    </div>

                    @if($company->logo)
                        <div class="mb-3 flex items-center justify-center p-3 rounded-xl bg-gray-50 dark:bg-gray-950 border border-gray-100 dark:border-gray-800">
                            <img src="{{ asset('storage/' . $company->logo) }}" alt="{{ $company->name }}" class="h-12 w-auto object-contain" />
                        </div>
                    @endif

                    <div>
                        <label for="logo" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                            Upload New Logo (PNG / JPG)
                        </label>
                        <input id="logo" type="file" name="logo" accept="image/*"
                            class="block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-950/30 dark:file:text-brand-400" />
                        @error('logo') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
