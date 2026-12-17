@extends('layouts.app', ['title' => 'Bulk Checkout Assets'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Bulk Checkout Assets"
            description="Assign all {{ count($assets) }} selected assets to one employee."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')]]">
            <a href="{{ route('assets.index') }}"
               class="asset-link inline-flex min-h-9 items-center gap-1.5">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Change Selection
            </a>
        </x-assets.page-header>

        @php
            $userOptions = array_merge(
                [['id' => '', 'text' => 'Select User']],
                $users->map(fn($u) => ['id' => $u->id, 'text' => $u->name . ' (' . ($u->department?->name ?? $u->email) . ')'])->toArray()
            );
            $departmentOptions = array_merge(
                [['id' => '', 'text' => 'Select Department (Auto from User)']],
                $departments->map(fn($d) => ['id' => $d->id, 'text' => $d->name])->toArray()
            );
            $locationOptions = array_merge(
                [['id' => '', 'text' => 'Select Location (Auto from User)']],
                $locations->map(fn($l) => ['id' => $l->id, 'text' => $l->name])->toArray()
            );
        @endphp

        <x-assets.checkout-form :users="$users" :action="route('assets.bulk-checkout.process')">
            @foreach($assets as $a)
                <input type="hidden" name="ids[]" value="{{ $a->id }}">
            @endforeach

            {{-- Main Column --}}
            <div class="space-y-4">
                {{-- Selected Assets Badges --}}
                <div class="asset-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <i data-lucide="layers" class="w-4 h-4 text-brand-500"></i>
                            <h2 class="asset-heading">Selected Assets ({{ count($assets) }})</h2>
                        </div>
                        <a href="{{ route('assets.index') }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">
                            Modify Selection
                        </a>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @foreach($assets as $a)
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs text-gray-700 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 font-medium">
                                <i data-lucide="monitor" class="w-3.5 h-3.5 text-brand-500"></i>
                                <strong class="font-mono text-gray-900 dark:text-white">{{ $a->asset_tag }}</strong>
                                <span class="text-gray-500 dark:text-gray-400">({{ optional($a->product?->brand)->name }} {{ $a->product?->model ?? $a->device_name }})</span>
                                @if($a->serial_number)
                                    <span class="font-mono text-xs text-gray-500 dark:text-gray-400">S/N: {{ $a->serial_number }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>

                {{-- Recipient & Assignment --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="user-check" class="size-4" aria-hidden="true"></i>Recipient & Assignment Target</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Choose the employee who will receive all selected assets</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <x-form.searchable-select
                                name="checked_out_to_user_id"
                                label="Checkout to User"
                                :options="$userOptions"
                                :selected="old('checked_out_to_user_id')"
                                placeholder="Select User"
                                required="true"
                            />
                            @error('checked_out_to_user_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select
                                name="department_id"
                                label="Department"
                                :options="$departmentOptions"
                                :selected="old('department_id')"
                                placeholder="Select Department"
                            />
                            @error('department_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select
                                name="location_id"
                                label="Location"
                                :options="$locationOptions"
                                :selected="old('location_id')"
                                placeholder="Select Location"
                            />
                            @error('location_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.date-picker
                                id="checked_out_at"
                                name="checked_out_at"
                                label="Checkout Date"
                                placeholder="Select checkout date"
                                defaultDate="{{ old('checked_out_at', date('Y-m-d')) }}"
                            />
                        </div>

                        <div>
                            <x-form.date-picker
                                id="expected_return_date"
                                name="expected_return_date"
                                label="Expected Return Date (Optional)"
                                placeholder="Select target return date"
                                defaultDate="{{ old('expected_return_date') }}"
                            />
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-notes">Notes / Scope Description</label>
                            <textarea id="asset-notes" name="notes" rows="3" placeholder="Batch checkout purpose, project name, or package description..."
                                class="asset-input">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="min-w-0 space-y-4">
                <div class="asset-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <i data-lucide="log-out" class="w-4 h-4 text-brand-500"></i>
                            <h2 class="asset-heading">Batch Action</h2>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                            {{ count($assets) }} Units
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <button type="submit" class="asset-primary w-full">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            Checkout {{ count($assets) }} Assets
                        </button>

                        <a href="{{ route('assets.index') }}" class="asset-action w-full">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </x-assets.checkout-form>
    </div>
@endsection
