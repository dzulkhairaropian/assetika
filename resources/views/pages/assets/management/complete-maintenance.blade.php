@extends('layouts.app', ['title' => 'Complete Asset Maintenance'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Complete Asset Maintenance"
            description="Record the outcome, final cost and return status of {{ $asset->asset_tag }}."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')], ['label' => $asset->asset_tag, 'url' => route('assets.show', $asset)]]">
            <a href="{{ route('assets.show', $asset) }}"
               class="asset-link inline-flex min-h-9 items-center gap-1.5">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Asset
            </a>
        </x-assets.page-header>

        <form action="{{ route('assets.maintenance.complete.process', [$asset, $maintenance]) }}" method="POST" enctype="multipart/form-data" class="asset-form">
            @csrf

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card 1: Maintenance History Overview (Read-Only) --}}
                <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-gray-950/50 md:p-6">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 flex items-center gap-2">
                        <i data-lucide="clock" class="w-4 h-4 text-brand-500"></i>
                        Dispatched Ticket Information
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-gray-400 block text-[11px]">Vendor / Provider:</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $maintenance->service_provider ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[11px]">Start Date:</span>
                            <span class="font-mono text-gray-800 dark:text-gray-200">{{ $maintenance->start_date?->format('d M Y') ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block text-[11px]">Estimated Cost:</span>
                            <span class="font-mono text-gray-800 dark:text-gray-200">Rp {{ number_format($maintenance->cost, 0, ',', '.') }}</span>
                        </div>
                        @if($maintenance->description)
                            <div class="md:col-span-3 pt-2 border-t border-gray-200/50 dark:border-gray-800">
                                <span class="text-gray-400 block text-[11px]">Reported Issue:</span>
                                <p class="text-gray-800 dark:text-gray-200 mt-0.5 leading-relaxed">{{ $maintenance->description }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Card 2: Completion Entry --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="check-circle" class="size-4" aria-hidden="true"></i>Completion Details</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Actual completion date, final invoices, and restored status</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <x-form.date-picker
                                id="completion_date"
                                name="completion_date"
                                label="Completion Date"
                                placeholder="Select completion date"
                                defaultDate="{{ old('completion_date', date('Y-m-d')) }}"
                            />
                            @error('completion_date') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="asset-field mb-1.5 block" for="asset-cost">
                                Final Actual Cost <span class="text-error-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">Rp</span>
                                <input type="number" id="asset-cost" name="cost" value="{{ old('cost', $maintenance->cost) }}" step="0.01" min="0" required placeholder="0.00"
                                    class="asset-input pl-9 font-mono placeholder:font-sans" />
                            </div>
                            @error('cost') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-status_id">
                                Status After Maintenance <span class="text-error-500">*</span>
                            </label>
                            <select id="asset-status_id" name="status_id" required
                                class="asset-input">
                                @foreach($statuses as $st)
                                    <option value="{{ $st->id }}" {{ old('status_id', $st->name == 'Ready to Deploy' ? $st->id : '') == $st->id ? 'selected' : '' }}>
                                        {{ $st->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Select <strong>Ready to Deploy</strong> if repair succeeded, <strong>Broken</strong> if unrepairable, or <strong>Retired</strong> to decommission immediately.
                            </p>
                            @error('status_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2 rounded-xl border border-amber-200/70 bg-amber-50/50 p-3.5 dark:border-amber-900/30 dark:bg-amber-950/20">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" name="is_components_stripped" value="1" {{ old('is_components_stripped', $asset->is_components_stripped) ? 'checked' : '' }}
                                    class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
                                <div>
                                    <span class="text-xs font-semibold text-gray-900 dark:text-white">Components Stripped / Salvaged (RAM & SSD removed)</span>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Check if parts were removed or harvested when repair was unsuccessful.</p>
                                </div>
                            </label>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-notes">
                                Completion Notes / Repair Resolution
                            </label>
                            <textarea id="asset-notes" name="notes" rows="3" placeholder="Summary of work completed, replaced components (e.g. replaced keyboard), or test outcomes..."
                                class="asset-input">{{ old('notes') }}</textarea>
                            @error('notes') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Action Card --}}
            <div class="min-w-0 space-y-4">
                <x-assets.summary :asset="$asset" />
                <div class="asset-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500"></i>
                            <h2 class="asset-heading">Confirmation</h2>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                            Complete
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <button type="submit" class="asset-primary w-full">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            Complete Maintenance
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
