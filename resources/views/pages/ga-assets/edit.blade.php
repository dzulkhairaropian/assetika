@extends('layouts.app')

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit GA Asset" :items="[['label' => 'GA Assets', 'url' => route('ga-assets.index')]]" />

        <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">
            Update GA asset details for {{ $ga_asset->asset_tag ?? $ga_asset->name }}.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if($errors->any())
            <x-ui.alert variant="error" :message="$errors->first()" />
        @endif

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Asset details</h2>
                <span class="text-xs text-gray-500 dark:text-gray-400">Fields marked * are required</span>
            </div>

            <form action="{{ route('ga-assets.update', $asset) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- General information -->
                <div class="space-y-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">General Information</h3>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Asset Name <span class="text-error-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $asset->name) }}" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                            @error('name') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Qty <span class="text-error-500">*</span></label>
                            <input type="number" name="qty" value="{{ old('qty', $asset->qty) }}" min="1" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                            @error('qty') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Asset Code <span class="text-error-500">*</span></label>
                            <input type="text" name="asset_code" value="{{ old('asset_code', $asset->asset_code) }}" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                            @error('asset_code') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Inventory Number</label>
                            <input type="text" name="inventory_number" value="{{ old('inventory_number', $asset->inventory_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                            @error('inventory_number') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Category <span class="text-error-500">*</span></label>
                            <select name="category_id" id="ga_category_id" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition">
                                <option value="">Select Category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id', $asset->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Subcategory</label>
                            <select name="subcategory_id" id="ga_subcategory_id"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition">
                                <option value="">Select Subcategory</option>
                                @foreach($subcategories as $sub)
                                    <option value="{{ $sub->id }}" {{ old('subcategory_id', $asset->subcategory_id) == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                                @endforeach
                            </select>
                            @error('subcategory_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Brand</label>
                            <input type="text" name="brand" value="{{ old('brand', $asset->brand) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Model</label>
                            <input type="text" name="model" value="{{ old('model', $asset->model) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Serial Number</label>
                            <input type="text" name="serial_number" value="{{ old('serial_number', $asset->serial_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Status <span class="text-error-500">*</span></label>
                            <select name="status" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition">
                                @foreach($statuses as $status)
                                    <option value="{{ $status }}" {{ old('status', $asset->status) == $status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Acquisition and financials -->
                <div class="space-y-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Acquisition & Financials</h3>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Acquisition Year</label>
                            <input type="number" name="acquisition_year" value="{{ old('acquisition_year', $asset->acquisition_year) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Acquisition Source</label>
                            <select name="acquisition_source" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition">
                                <option value="Pembelian" {{ old('acquisition_source', $asset->acquisition_source) == 'Pembelian' ? 'selected' : '' }}>Purchase</option>
                                <option value="Hibah" {{ old('acquisition_source', $asset->acquisition_source) == 'Hibah' ? 'selected' : '' }}>Grant</option>
                                <option value="Sewa" {{ old('acquisition_source', $asset->acquisition_source) == 'Sewa' ? 'selected' : '' }}>Lease</option>
                                <option value="Lainnya" {{ old('acquisition_source', $asset->acquisition_source) == 'Lainnya' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Purchase Date <span class="text-error-500">*</span></label>
                            <input type="date" name="purchase_date" value="{{ old('purchase_date', $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : '') }}" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Vendor Name</label>
                            <input type="text" name="vendor_name" value="{{ old('vendor_name', $asset->vendor_name) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Invoice Number</label>
                            <input type="text" name="invoice_number" value="{{ old('invoice_number', $asset->invoice_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Purchase Price (Rp) <span class="text-error-500">*</span></label>
                            <input type="number" step="0.01" name="purchase_price" value="{{ old('purchase_price', $asset->purchase_price) }}" required
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Additional Cost (Rp)</label>
                            <input type="number" step="0.01" name="additional_cost" value="{{ old('additional_cost', $asset->additional_cost) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Warranty (Months)</label>
                            <input type="number" name="warranty_period_month" value="{{ old('warranty_period_month', $asset->warranty_period_month) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Warranty Expiry Date</label>
                            <input type="date" name="warranty_expiry_date" value="{{ old('warranty_expiry_date', $asset->warranty_expiry_date ? $asset->warranty_expiry_date->format('Y-m-d') : '') }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>
                    </div>
                </div>

                <!-- Optional vehicle specifications -->
                <div class="space-y-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Vehicle Details (Optional)</h3>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Plate</label>
                            <input type="text" name="vehicle[license_plate]" value="{{ old('vehicle.license_plate', optional($asset->vehicle)->license_plate) }}" placeholder="e.g. B 1234 ABC"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Chassis Number</label>
                            <input type="text" name="vehicle[chassis_number]" value="{{ old('vehicle.chassis_number', optional($asset->vehicle)->chassis_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Engine Number</label>
                            <input type="text" name="vehicle[engine_number]" value="{{ old('vehicle.engine_number', optional($asset->vehicle)->engine_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">BPKB Number</label>
                            <input type="text" name="vehicle[bpkb_number]" value="{{ old('vehicle.bpkb_number', optional($asset->vehicle)->bpkb_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">STNK Number</label>
                            <input type="text" name="vehicle[stnk_number]" value="{{ old('vehicle.stnk_number', optional($asset->vehicle)->stnk_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Annual Vehicle Tax Due</label>
                            <input type="date" name="vehicle[tax_due_date]" value="{{ old('vehicle.tax_due_date', optional($asset->vehicle)->tax_due_date ? optional($asset->vehicle)->tax_due_date->format('Y-m-d') : '') }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Plate Renewal Due</label>
                            <input type="date" name="vehicle[plate_expiry_date]" value="{{ old('vehicle.plate_expiry_date', optional($asset->vehicle)->plate_expiry_date ? optional($asset->vehicle)->plate_expiry_date->format('Y-m-d') : '') }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Last Service Date</label>
                            <input type="date" name="vehicle[last_service_date]" value="{{ old('vehicle.last_service_date', optional($asset->vehicle)->last_service_date ? optional($asset->vehicle)->last_service_date->format('Y-m-d') : '') }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Last Odometer Reading (km)</label>
                            <input type="number" name="vehicle[last_odometer]" value="{{ old('vehicle.last_odometer', optional($asset->vehicle)->last_odometer) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Insurance Policy Number</label>
                            <input type="text" name="vehicle[insurance_policy_number]" value="{{ old('vehicle.insurance_policy_number', optional($asset->vehicle)->insurance_policy_number) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Insurance Expiry Date</label>
                            <input type="date" name="vehicle[insurance_expiry_date]" value="{{ old('vehicle.insurance_expiry_date', optional($asset->vehicle)->insurance_expiry_date ? optional($asset->vehicle)->insurance_expiry_date->format('Y-m-d') : '') }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Fuel Consumption (km/l)</label>
                            <input type="number" step="0.1" name="vehicle[fuel_consumption]" value="{{ old('vehicle.fuel_consumption', optional($asset->vehicle)->fuel_consumption) }}"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                        </div>
                    </div>
                </div>

                <!-- Media -->
                <div class="space-y-3">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Asset Media</h3>
                    @if($asset->image)
                        <div class="mb-4">
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Current Image</label>
                            <img src="{{ Storage::disk('public')->url($asset->image) }}" alt="Current image of {{ $asset->name }}" class="h-32 w-32 rounded-lg border border-gray-200 object-cover dark:border-gray-800">
                        </div>
                    @endif
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Replace Image</label>
                        <input type="file" name="image" accept="image/*"
                            class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400" />
                    </div>
                </div>

                <!-- Form actions -->
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <a href="{{ route('ga-assets.index') }}" class="inline-flex justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                            Cancel
                        </a>
                        <button type="submit" class="inline-flex justify-center rounded-lg bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 transition-colors">
                            Update GA Asset
                        </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('ga_category_id')?.addEventListener('change', function() {
            const catId = this.value;
            const subSelect = document.getElementById('ga_subcategory_id');
            if (!subSelect) return;
            subSelect.replaceChildren(new Option('Loading...', ''));
            if (!catId) {
                subSelect.replaceChildren(new Option('Select Subcategory', ''));
                return;
            }
            fetch(`{{ route('ga-assets.subcategories-ajax') }}?category_id=${catId}`)
                .then(res => res.json())
                .then(data => {
                    subSelect.replaceChildren(new Option('Select Subcategory', ''));
                    data.forEach(item => subSelect.add(new Option(item.name, item.id)));
                })
                .catch(() => subSelect.replaceChildren(new Option('Unable to load subcategories', '')));
        });
    </script>
@endsection
