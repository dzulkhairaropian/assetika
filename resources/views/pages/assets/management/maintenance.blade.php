@extends('layouts.app', ['title' => 'Send Asset to Maintenance'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Send Asset to Maintenance"
            description="Record the issue and send {{ $asset->asset_tag }} for repair or service."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')], ['label' => $asset->asset_tag, 'url' => route('assets.show', $asset)]]">
            <a href="{{ route('assets.show', $asset) }}"
               class="asset-link inline-flex min-h-9 items-center gap-1.5">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Asset
            </a>
        </x-assets.page-header>

        <form action="{{ route('assets.maintenance.process', $asset) }}" method="POST" enctype="multipart/form-data" class="asset-form">
            @csrf

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Maintenance Ticket Details --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="wrench" class="size-4" aria-hidden="true"></i>Service & Repair Details</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Vendor workshop, start timeline, issue diagnosis, and initial estimates</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <label class="asset-field mb-1.5 block" for="asset-service_provider">
                                Service Provider / Vendor Workshop <span class="text-error-500">*</span>
                            </label>
                            <select id="asset-service_provider" name="service_provider" required
                                class="asset-input">
                                <option value="">Select service provider...</option>
                                @foreach($vendors as $vendor)
                                    <option value="{{ $vendor->name }}" @selected(old('service_provider') === $vendor->name)>{{ $vendor->name }}</option>
                                @endforeach
                            </select>
                            @error('service_provider') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.date-picker
                                id="start_date"
                                name="start_date"
                                label="Service Start Date"
                                placeholder="Select start date"
                                defaultDate="{{ old('start_date', date('Y-m-d')) }}"
                            />
                            @error('start_date') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-cost">
                                Initial Estimated Cost
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">Rp</span>
                                <input type="number" id="asset-cost" name="cost" value="{{ old('cost') }}" step="0.01" min="0" placeholder="0.00"
                                    class="asset-input pl-9 font-mono placeholder:font-sans" />
                            </div>
                            @error('cost') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-description">
                                Description of Issue / Service Required <span class="text-error-500">*</span>
                            </label>
                            <textarea id="asset-description" name="description" rows="3" required placeholder="Describe issue symptom (e.g. Broken keyboard, OS boot failure, battery bloat)..."
                                class="asset-input">{{ old('description') }}</textarea>
                            @error('description') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-notes">
                                Internal Notes (Optional)
                            </label>
                            <textarea id="asset-notes" name="notes" rows="2" placeholder="Additional logistics notes or courier dispatch reference..."
                                class="asset-input">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions & Hardware Info --}}
            <div class="min-w-0 space-y-4">
                <x-assets.summary :asset="$asset" />
                <div class="asset-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <i data-lucide="wrench" class="w-4 h-4 text-amber-500"></i>
                            <h2 class="asset-heading">Confirmation</h2>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                            Service
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <button type="submit" class="asset-primary w-full">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            Send to Maintenance
                        </button>

                        <a href="{{ route('assets.show', $asset) }}" class="asset-action w-full">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            <span>Cancel</span>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
