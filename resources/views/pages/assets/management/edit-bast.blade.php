@extends('layouts.app', ['title' => 'Edit Handover Document'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Edit Handover Document"
            description="Update the signatories, handover date and included accessories for {{ $asset->asset_tag }}."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')], ['label' => $asset->asset_tag, 'url' => route('assets.show', $asset)]]">
            <a href="{{ route('assets.show', $asset) }}"
               class="asset-link inline-flex min-h-9 items-center gap-1.5">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Asset
            </a>
        </x-assets.page-header>

        <form action="{{ route('assets.bast.update', [$asset, $checkout]) }}" method="POST" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Column --}}
            <div class="space-y-4">
                {{-- Card: Handover Parties --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="users" class="size-4" aria-hidden="true"></i>Handover Parties & Signatories</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Designate the giver, recipient, and supervisory signing authority</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <x-form.searchable-select
                                name="checked_out_by_user_id"
                                label="First Party (Giver / IT Admin)"
                                :options="$userOpts"
                                :selected="old('checked_out_by_user_id', $checkout->checked_out_by_user_id)"
                                placeholder="Select Giver"
                                required="true"
                            />
                            @error('checked_out_by_user_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select
                                name="checked_out_to_user_id"
                                label="Second Party (Receiver / User)"
                                :options="$userOpts"
                                :selected="old('checked_out_to_user_id', $checkout->checked_out_to_user_id)"
                                placeholder="Select Receiver"
                                required="true"
                            />
                            @error('checked_out_to_user_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <x-form.searchable-select
                                name="supervisor_user_id"
                                label="Knowing Party (Receiver Supervisor / Department Manager)"
                                :options="$userOpts"
                                :selected="old('supervisor_user_id', $checkout->supervisor_user_id)"
                                placeholder="Select Supervisor (Leave blank for IT Manager)"
                            />
                            @error('supervisor_user_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Card: Dates & Completeness --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="calendar" class="size-4" aria-hidden="true"></i>Handover Dates & Completeness</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Official execution date and device accessories documentation</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <x-form.date-picker
                                id="checked_out_at"
                                name="checked_out_at"
                                label="Handover Date"
                                placeholder="Select handover date"
                                defaultDate="{{ old('checked_out_at', optional($checkout->checked_out_at)->format('Y-m-d')) }}"
                            />
                            @error('checked_out_at') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-checkout_notes">
                                Completeness & Handover Notes
                            </label>
                            <textarea id="asset-checkout_notes" name="checkout_notes" rows="4" placeholder="Detail hardware items provided (e.g. Unit laptop, Charger adaptor 65W, Bag, Mouse wireless, Dongle HDMI)..."
                                class="asset-input">{{ old('checkout_notes', $checkout->checkout_notes) }}</textarea>
                            @error('checkout_notes') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="min-w-0 space-y-4">
                <x-assets.summary :asset="$asset" />
                <div class="asset-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <i data-lucide="file-text" class="w-4 h-4 text-brand-500"></i>
                            <h2 class="asset-heading">Handover Actions</h2>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                            PDF Document
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <button type="submit" class="asset-primary w-full">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            Save Handover Changes
                        </button>

                        <a href="{{ route('assets.bast', [$asset, $checkout]) }}" target="_blank"
                           class="asset-action w-full">
                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                            Preview PDF
                        </a>

                        <a href="{{ route('assets.show', $asset) }}" class="asset-action w-full">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
