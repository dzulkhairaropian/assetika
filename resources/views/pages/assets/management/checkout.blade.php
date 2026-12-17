@extends('layouts.app', ['title' => 'Asset Checkout'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Asset Checkout"
            description="Assign {{ $asset->asset_tag }} to a recipient and record the handover."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')], ['label' => $asset->asset_tag, 'url' => route('assets.show', $asset)]]">
            <a href="{{ route('assets.show', $asset) }}"
               class="asset-link inline-flex min-h-9 items-center gap-1.5">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Asset
            </a>
        </x-assets.page-header>

        @php
            $userOptions = array_merge(
                [['id' => '', 'text' => 'Select User']],
                $users->map(fn($u) => ['id' => $u->id, 'text' => $u->name . ' (' . ($u->department?->name ?? $u->email) . ')'])->toArray()
            );
            $departmentOptions = array_merge(
                [['id' => '', 'text' => 'Select Department']],
                $departments->map(fn($d) => ['id' => $d->id, 'text' => $d->name])->toArray()
            );
            $locationOptions = array_merge(
                [['id' => '', 'text' => 'Select Location']],
                $locations->map(fn($l) => ['id' => $l->id, 'text' => $l->name])->toArray()
            );
            $supervisorOptions = array_merge(
                [['id' => '', 'text' => 'Select Supervisor / Manager']],
                $supervisors->map(fn($s) => ['id' => $s->id, 'text' => $s->name . ($s->department ? ' - ' . $s->department->name : '')])->toArray()
            );
        @endphp

        <x-assets.checkout-form :users="$users" :action="route('assets.checkout.process', $asset)" enctype="multipart/form-data">

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card 1: Handover Target & Location --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="user-check" class="size-4" aria-hidden="true"></i>Assignment Target</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Recipient employee, operating department, and office location</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <x-form.searchable-select
                                name="checked_out_to_user_id"
                                label="Checkout to User (Recipient)"
                                :options="$userOptions"
                                :selected="old('checked_out_to_user_id')"
                                placeholder="Search & select recipient employee"
                                required="true"
                            />
                            @error('checked_out_to_user_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select
                                name="department_id"
                                label="Department"
                                :options="$departmentOptions"
                                :selected="old('department_id', $asset->department_id)"
                                placeholder="Select Department"
                                required="true"
                            />
                            @error('department_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select
                                name="location_id"
                                label="Physical Location"
                                :options="$locationOptions"
                                :selected="old('location_id', $asset->location_id)"
                                placeholder="Select Location"
                                required="true"
                            />
                            @error('location_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <x-form.searchable-select
                                name="supervisor_user_id"
                                label="Supervisor / Knowing Party (Optional)"
                                :options="$supervisorOptions"
                                :selected="old('supervisor_user_id')"
                                placeholder="Select Supervisor / Manager"
                            />
                            @error('supervisor_user_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Card 2: Handover Schedule & Terms --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="calendar" class="size-4" aria-hidden="true"></i>Dates & Handover Notes</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Schedule timeline and return conditions</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <x-form.date-picker
                                id="checked_out_at"
                                name="checked_out_at"
                                label="Checkout / Handover Date"
                                placeholder="Select checkout date"
                                defaultDate="{{ old('checked_out_at', date('Y-m-d')) }}"
                            />
                            @error('checked_out_at') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.date-picker
                                id="expected_return_date"
                                name="expected_return_date"
                                label="Expected Return Date (For Temporary Loans)"
                                placeholder="Leave empty for permanent assignment"
                                defaultDate="{{ old('expected_return_date') }}"
                            />
                            @error('expected_return_date') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-checkout_notes">
                                Handover Notes / Equipment Completeness
                            </label>
                            <textarea id="asset-checkout_notes" name="checkout_notes" rows="3" placeholder="Condition remarks, included peripherals (charger, bag, mouse), or special handover instructions..."
                                class="asset-input">{{ old('checkout_notes') }}</textarea>
                            @error('checkout_notes') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions & Asset Card --}}
            <div class="min-w-0 space-y-4">
                <x-assets.summary :asset="$asset" />
                <div class="asset-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <i data-lucide="log-out" class="w-4 h-4 text-brand-500"></i>
                            <h2 class="asset-heading">Confirmation</h2>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                            Checkout
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <button type="submit" class="asset-primary w-full">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            Confirm & Checkout Asset
                        </button>

                        <a href="{{ route('assets.show', $asset) }}" class="asset-action w-full">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            <span>Cancel</span>
                        </a>
                    </div>
                </div>
            </div>
        </x-assets.checkout-form>
    </div>
@endsection
