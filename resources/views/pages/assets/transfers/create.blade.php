@extends('layouts.app', ['title' => 'Create Asset Transfer'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Create Asset Transfer"
            description="Request a move to another company, department or office."
            :items="[['label' => 'Asset Transfers', 'url' => route('asset-transfers.index')]]" :navigation="true">
            <a href="{{ route('asset-transfers.index') }}"
               class="asset-link inline-flex min-h-9 items-center gap-1.5">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Transfers
            </a>
        </x-assets.page-header>

        @php
            $assetOptions = array_merge(
                [['id' => '', 'text' => 'Select Available Asset']],
                $assets->map(fn($a) => [
                    'id' => $a->id,
                    'text' => $a->asset_tag . ' - ' . ($a->product?->brand?->name ?? '') . ' ' . ($a->product?->model ?? $a->device_name) . ' (' . ($a->department?->company?->name ?? 'No Company') . ')'
                ])->toArray()
            );
            $destinationDepartments = $companies->flatMap(fn ($company) => $company->departments->map(fn ($department) => [
                'id' => (string) $department->id, 'company_id' => (string) $company->id, 'name' => $department->name,
            ]))->values();
            $destinationLocations = $companies->flatMap(fn ($company) => $company->locations->map(fn ($location) => [
                'id' => (string) $location->id, 'company_id' => (string) $company->id, 'name' => $location->name,
            ]))->values();
        @endphp

        <form action="{{ route('asset-transfers.store') }}" method="POST" class="asset-form"
              x-data="{
                  companyId: @js((string) old('to_company_id', '')),
                  departmentId: @js((string) old('to_department_id', '')),
                  locationId: @js((string) old('to_location_id', '')),
                  departments: @js($destinationDepartments),
                  locations: @js($destinationLocations),
              }">
            @csrf

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: Transfer Scope & Destination --}}
                <div class="asset-panel">
                    <div class="space-y-1 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <h2 class="asset-heading"><i data-lucide="arrow-right-left" class="size-4" aria-hidden="true"></i>Relocation Routing</h2>
                        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Select target hardware and choose destination entity</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <x-form.searchable-select
                                name="asset_id"
                                label="Asset to Transfer"
                                :options="$assetOptions"
                                :selected="old('asset_id', $selectedAsset?->id)"
                                placeholder="Select Available Asset"
                                required="true"
                            />
                            @error('asset_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label for="to_company_id" class="asset-field mb-1.5 block">Destination Company <span class="text-error-500" aria-hidden="true">*</span></label>
                            <select id="to_company_id" name="to_company_id" x-model="companyId" @change="departmentId = ''; locationId = ''" required
                                    class="asset-input">
                                <option value="">Select company</option>
                                @foreach($companies as $company)
                                    <option value="{{ $company->id }}">{{ $company->name }} ({{ $company->code }})</option>
                                @endforeach
                            </select>
                            @error('to_company_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="to_department_id" class="asset-field mb-1.5 block">Destination Department</label>
                            <select id="to_department_id" name="to_department_id" x-model="departmentId" :disabled="!companyId"
                                    class="asset-input">
                                <option value="">Unassigned</option>
                                <template x-for="department in departments.filter(item => item.company_id === companyId)" :key="department.id">
                                    <option :value="department.id" x-text="department.name"></option>
                                </template>
                            </select>
                            @error('to_department_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="to_location_id" class="asset-field mb-1.5 block">Destination Location</label>
                            <select id="to_location_id" name="to_location_id" x-model="locationId" :disabled="!companyId"
                                    class="asset-input">
                                <option value="">Unassigned</option>
                                <template x-for="location in locations.filter(item => item.company_id === companyId)" :key="location.id">
                                    <option :value="location.id" x-text="location.name"></option>
                                </template>
                            </select>
                            @error('to_location_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 lg:col-span-1 xl:col-span-2">
                            <label class="asset-field mb-1.5 block" for="asset-reason">
                                Justification / Reason for Transfer
                            </label>
                            <textarea id="asset-reason" name="reason" rows="3" placeholder="Reason for inter-company, project, or organizational relocation..."
                                class="asset-input">{{ old('reason') }}</textarea>
                            @error('reason') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sidebar Column: Action & Help --}}
            <div class="min-w-0 space-y-4">
                {{-- Policy Notice Card --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 text-xs text-gray-500 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-semibold text-gray-800 dark:text-gray-200">
                        <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
                        Transfer Procedure
                    </div>
                    <p class="text-[11px] leading-relaxed">
                        Submitted transfers remain in <strong>Pending</strong> state until approved by an IT Administrator or department head.
                    </p>
                    <p class="text-[11px] leading-relaxed">An unassigned destination department or location clears the asset's current value when approved.</p>
                </div>

                <div class="asset-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <i data-lucide="send" class="w-4 h-4 text-brand-500"></i>
                            <h2 class="asset-heading">Submission</h2>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                            Needs Approval
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <button type="submit" class="asset-primary w-full">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            Submit Transfer Request
                        </button>

                        <a href="{{ route('asset-transfers.index') }}" class="asset-action w-full">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            <span>Cancel</span>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
