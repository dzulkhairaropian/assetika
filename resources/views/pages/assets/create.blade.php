@extends('layouts.app', ['title' => 'Create IT Asset'])

@section('content')
@php
    $statusId = old('status_id', $statuses->firstWhere('name', 'Ready to Deploy')?->id);
    $releaseDate = old('release_date', $clonedAsset?->release_date?->toDateString() ?? today()->toDateString());
    $warrantyDate = old('warranty_expiry_date', $clonedAsset?->warranty_expiry_date?->toDateString());
    $stripped = (bool) old('is_components_stripped', $clonedAsset?->is_components_stripped);
    $hasSale = filled(old('sale_price')) || filled(old('buyer_name')) || filled(old('sale_date'));
@endphp

<div class="space-y-4">
    <x-assets.page-header heading="Create IT Asset"
        description="Register a device, assign its department and record its specifications, purchase and warranty."
        :items="[['label' => 'IT Assets', 'url' => route('assets.index')]]" />

    <form action="{{ route('assets.store') }}" method="POST" class="asset-form lg:grid-rows-[auto_1fr]"
          x-data="{
              summary: { product: '', status: '', department: '', location: '' },
              serial: @js(old('serial_number', '')),
              holder: @js(old('user_name', '')),
              released: @js($releaseDate),
              warranty: @js($warrantyDate),
              customWarranty: @js(filled($warrantyDate)),
              stripped: @js($stripped ? '1' : '0'),
              generateSerial() {
                  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                  this.serial = 'DUMMY-SN-' + Array.from({ length: 8 }, () => chars[Math.floor(Math.random() * chars.length)]).join('');
              },
              updateWarranty(value) {
                  if (this.customWarranty) return;
                  if (!value) { this.warranty = ''; return; }
                  const date = new Date(value);
                  date.setUTCFullYear(date.getUTCFullYear() + 1);
                  this.warranty = date.toISOString().slice(0, 10);
              }
          }">
        @csrf

        <div class="min-w-0 space-y-4 lg:col-start-1 lg:row-span-2 lg:row-start-1">
            <section class="asset-panel">
                <h2 class="flex items-center gap-2 font-semibold">
                    <i data-lucide="monitor" class="size-4 text-brand-500" aria-hidden="true"></i>
                    Identification &amp; assignment
                </h2>
                @if($clonedAsset)
                    <div class="flex items-start gap-2 rounded-lg bg-brand-50 p-2.5 text-xs text-brand-800 dark:bg-brand-500/10 dark:text-brand-300">
                        <i data-lucide="copy" class="size-4 shrink-0" aria-hidden="true"></i>
                        <p><strong>Cloning Asset:</strong> {{ $clonedAsset->asset_tag }} &middot; {{ $clonedAsset->product?->brand?->name }} {{ $clonedAsset->product?->model ?: $clonedAsset->product?->name }}. Enter a new serial number for this unit.</p>
                    </div>
                @endif
                <div class="grid min-w-0 gap-3 sm:grid-cols-2">
                    <x-assets.entry-field name="product_id" label="Product model" required>
                        <x-form.searchable-select name="product_id" id="product_id" :options="$productOpts"
                            :selected="old('product_id', $clonedAsset?->product_id)" placeholder="Select a product" required
                            input-class="asset-input" x-effect="summary.product = selectedId ? selectedLabel : ''" />
                    </x-assets.entry-field>

                    <x-assets.entry-field name="serial_number" label="Serial number (S/N)" required>
                        <div class="flex gap-2">
                            <input id="serial_number" name="serial_number" class="asset-input" required
                                   x-model="serial" value="{{ old('serial_number') }}" placeholder="Enter the hardware serial" @if($clonedAsset) autofocus @endif>
                            <button type="button" class="asset-action w-10 shrink-0 px-0" @click="generateSerial()"
                                    aria-label="Generate a temporary serial number" title="Generate a temporary serial number">
                                <i data-lucide="shuffle" class="size-4" aria-hidden="true"></i>
                            </button>
                        </div>
                    </x-assets.entry-field>

                    <x-assets.entry-field name="status_id" label="Initial status" required>
                        <x-form.searchable-select name="status_id" id="status_id" :options="$statusOpts"
                            :selected="$statusId" placeholder="Select a status" required
                            input-class="asset-input" x-effect="summary.status = selectedId ? selectedLabel : ''" />
                    </x-assets.entry-field>

                    <x-assets.entry-field name="release_date" label="Release / deployment date" required>
                        <input class="asset-input" id="release_date" name="release_date" type="date" required
                               value="{{ $releaseDate }}" x-model="released" @change="updateWarranty($el.value)">
                    </x-assets.entry-field>
                </div>

                <div class="grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2 xl:grid-cols-3 dark:border-gray-800">
                    <x-assets.entry-field name="department_id" label="Department" required>
                        <x-form.searchable-select name="department_id" id="department_id" :options="$deptOpts"
                            :selected="old('department_id', $clonedAsset?->department_id)" placeholder="Select a department" required
                            input-class="asset-input" x-effect="summary.department = selectedId ? selectedLabel : ''" />
                    </x-assets.entry-field>
                    <x-assets.entry-field name="location_id" label="Physical location">
                        <x-form.searchable-select name="location_id" id="location_id" :options="$locationOpts"
                            :selected="old('location_id', $clonedAsset?->location_id)" placeholder="Select a location"
                            input-class="asset-input" x-effect="summary.location = selectedId ? selectedLabel : ''" />
                    </x-assets.entry-field>
                    <x-assets.entry-field name="user_name" label="Assigned holder" class="sm:col-span-2 xl:col-span-1">
                        <input class="asset-input" id="user_name" name="user_name" x-model="holder"
                               value="{{ old('user_name') }}" placeholder="Employee name">
                    </x-assets.entry-field>
                </div>
            </section>

            <section class="asset-panel">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 font-semibold">
                        <i data-lucide="cpu" class="size-4 text-brand-500" aria-hidden="true"></i>
                        Hardware &amp; software
                    </h2>
                    <fieldset class="flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
                        <legend class="sr-only">Installed components</legend>
                        @foreach(['Complete', 'Stripped'] as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" class="peer sr-only" name="is_components_stripped" value="{{ $value }}"
                                       x-model="stripped" @checked($stripped === (bool) $value)>
                                <span class="block rounded-md px-2.5 py-1.5 text-xs font-semibold text-gray-600 peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow-xs peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:text-gray-400 dark:peer-checked:bg-gray-800 dark:peer-checked:text-brand-300">{{ $label }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                </div>
                <p x-show="stripped === '1'" x-cloak class="flex gap-2 rounded-lg bg-amber-50 p-2.5 text-xs text-amber-900 dark:bg-amber-500/10 dark:text-amber-300">
                    <i data-lucide="triangle-alert" class="size-4 shrink-0" aria-hidden="true"></i>
                    The RAM and SSD have been removed for maintenance or spare parts.
                </p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-assets.entry-field name="operating_system_id" label="Operating system">
                        <x-form.searchable-select name="operating_system_id" id="operating_system_id" :options="$osOpts"
                            :selected="old('operating_system_id', $clonedAsset?->operating_system_id)"
                            placeholder="Select an operating system" input-class="asset-input" />
                    </x-assets.entry-field>
                    <x-assets.entry-field name="accessories" label="Included accessories">
                        <input id="accessories" name="accessories" class="asset-input"
                               value="{{ old('accessories', $clonedAsset?->accessories) }}" placeholder="Charger, laptop bag, mouse">
                    </x-assets.entry-field>
                    <x-assets.entry-field name="specification" label="Specifications" class="sm:col-span-2">
                        <textarea class="asset-input" id="specification" name="specification" rows="2"
                                  placeholder="Processor, RAM, storage and display">{{ old('specification', $clonedAsset?->specification) }}</textarea>
                    </x-assets.entry-field>
                </div>
                <div class="grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2 dark:border-gray-800">
                    <x-assets.entry-field name="license_windows" label="Windows license key">
                        <x-product-key :editable="true" name="license_windows" label="Windows license key"
                            :value="old('license_windows', $clonedAsset?->license_windows)" input-class="asset-input" />
                    </x-assets.entry-field>
                    <x-assets.entry-field name="license_office" label="Office license key">
                        <x-product-key :editable="true" name="license_office" label="Office license key" input-class="asset-input"
                            :value="old('license_office', $clonedAsset?->license_office)" placeholder="Office license or account" />
                    </x-assets.entry-field>
                </div>
            </section>

            <section class="asset-panel">
                <h2 class="flex items-center gap-2 font-semibold">
                    <i data-lucide="receipt" class="size-4 text-brand-500" aria-hidden="true"></i>
                    Procurement &amp; warranty
                </h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-assets.entry-field name="vendor_id" label="Procurement vendor">
                        <x-form.searchable-select name="vendor_id" id="vendor_id" :options="$vendorOpts"
                            :selected="old('vendor_id', $clonedAsset?->vendor_id)" placeholder="Select a vendor" input-class="asset-input" />
                    </x-assets.entry-field>
                    <x-assets.entry-field name="depreciation_id" label="Depreciation profile">
                        <x-form.searchable-select name="depreciation_id" id="depreciation_id" input-class="asset-input"
                            :options="$depreciations->map(fn ($profile) => ['id' => $profile->id, 'text' => $profile->name.' ('.$profile->months.' months)'])->toArray()"
                            :selected="old('depreciation_id', $clonedAsset?->depreciation_id)" placeholder="Select a profile" />
                    </x-assets.entry-field>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <x-assets.entry-field name="purchase_date" label="Purchase Date">
                        <input type="date" name="purchase_date" id="purchase_date" class="asset-input"
                               value="{{ old('purchase_date', $clonedAsset?->purchase_date?->toDateString()) }}">
                    </x-assets.entry-field>
                    <x-assets.entry-field name="purchase_cost" label="Purchase cost">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-500 dark:text-gray-400">Rp</span>
                            <input type="number" step="0.01" id="purchase_cost" name="purchase_cost" class="asset-input pl-9"
                                   value="{{ old('purchase_cost', $clonedAsset?->purchase_cost) }}" placeholder="0.00">
                        </div>
                    </x-assets.entry-field>
                    <x-assets.entry-field name="warranty_expiry_date" label="Warranty expiry" class="sm:col-span-2 xl:col-span-1">
                        <input type="date" id="warranty_expiry_date" name="warranty_expiry_date" class="asset-input"
                               value="{{ $warrantyDate }}" x-model="warranty" @change="customWarranty = !!$el.value">
                    </x-assets.entry-field>
                </div>
                <details class="group border-t border-gray-100 pt-3 dark:border-gray-800"
                         @if($hasSale || $errors->hasAny(['sale_price', 'sale_date', 'buyer_name'])) open @endif>
                    <summary class="flex min-h-8 cursor-pointer list-none items-center justify-between gap-2 text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Disposal / sale details
                        <i data-lucide="chevron-down" class="size-4 group-open:rotate-180" aria-hidden="true"></i>
                    </summary>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <x-assets.entry-field name="sale_price" label="Sale price">
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-500 dark:text-gray-400">Rp</span>
                                <input type="number" step="0.01" id="sale_price" name="sale_price" class="asset-input pl-9"
                                       value="{{ old('sale_price') }}" placeholder="0.00">
                            </div>
                        </x-assets.entry-field>
                        <x-assets.entry-field name="buyer_name" label="Buyer name">
                            <input id="buyer_name" name="buyer_name" class="asset-input" value="{{ old('buyer_name') }}" placeholder="Person or company">
                        </x-assets.entry-field>
                        <x-assets.entry-field name="sale_date" label="Sale date" class="sm:col-span-2 xl:col-span-1">
                            <input type="date" id="sale_date" name="sale_date" class="asset-input" value="{{ old('sale_date') }}">
                        </x-assets.entry-field>
                    </div>
                </details>
            </section>

            <section class="asset-panel">
                <h2 class="flex items-center gap-2 font-semibold">
                    <i data-lucide="file-text" class="size-4 text-brand-500" aria-hidden="true"></i>
                    <span id="notes-label">Internal notes</span>
                </h2>
                <textarea class="asset-input" name="notes" id="notes" aria-labelledby="notes-label" rows="2"
                          placeholder="Condition, purchase background or other remarks">{{ old('notes', $clonedAsset?->notes) }}</textarea>
                @error('notes') <p role="alert" class="text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
            </section>
        </div>

        <section class="asset-panel min-w-0 lg:col-start-2 lg:row-start-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold">Asset summary</h2>
                <a href="{{ route('assets.index') }}" class="asset-link">Back to Inventory</a>
            </div>
            <div class="flex items-start gap-3 wrap-anywhere">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    <i data-lucide="monitor" class="size-5" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-brand-700 dark:text-brand-300" x-text="summary.product || 'New IT asset'">New IT asset</p>
                    <p class="mt-0.5 text-xs" x-text="summary.status || 'No status selected'"></p>
                </div>
            </div>
            <dl class="asset-facts">
                <dt>Serial number</dt><dd x-text="serial || 'Not entered'"></dd>
                <dt>Department</dt><dd x-text="summary.department || 'Not selected'"></dd>
                <dt>Location</dt><dd x-text="summary.location || 'Not selected'"></dd>
                <dt>Holder</dt><dd x-text="holder || 'Unassigned'"></dd>
                <dt>Release date</dt><dd x-text="released ? released.split('-').reverse().join('/') : 'Not entered'"></dd>
            </dl>
        </section>

        <section class="asset-panel min-w-0 lg:sticky lg:top-24 lg:col-start-2 lg:row-start-2">
            <h2 class="flex items-center gap-2 font-semibold">
                <i data-lucide="file-check" class="size-4 text-brand-500" aria-hidden="true"></i>
                Registration
            </h2>
            <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">The asset tag and device name are generated when you save. You can save a draft if details are missing.</p>
            <div class="flex flex-col gap-2">
                <button type="submit" class="asset-primary">
                    <i data-lucide="check" class="size-4" aria-hidden="true"></i>Save Asset
                </button>
                <button type="submit" name="create_another" value="1" class="asset-action">
                    <i data-lucide="plus" class="size-4" aria-hidden="true"></i>Save &amp; Add Another
                </button>
                <button type="submit" name="is_draft" value="1" formnovalidate class="asset-action">
                    <i data-lucide="file-text" class="size-4" aria-hidden="true"></i>Save as Draft
                </button>
                <a class="asset-action" href="{{ route('assets.index') }}">Cancel</a>
            </div>
        </section>
    </form>
</div>
@endsection
