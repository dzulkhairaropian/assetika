@extends('layouts.app', ['title' => 'Create GA Asset'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Create GA Asset" :items="[['label' => 'GA Assets', 'url' => route('ga-assets.index')]]" />

        <p class="-mt-3 ui-muted">
            Add a new General Affairs asset to inventory.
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

            <form action="{{ route('ga-assets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <!-- General information -->
                <div class="space-y-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">General Information</h3>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Asset Name <span class="text-error-500">*</span></label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Toyota Innova E" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="qty" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Qty <span class="text-error-500">*</span></label>
                            <input id="qty" type="number" name="qty" value="{{ old('qty', 1) }}" min="1" required
                                class="asset-input" />
                            @error('qty') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="asset_code" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Asset Code <span class="text-error-500">*</span></label>
                            <input id="asset_code" type="text" name="asset_code" value="{{ old('asset_code', $defaultCode) }}" required
                                class="asset-input" />
                            @error('asset_code') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="inventory_number" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Inventory Number</label>
                            <input id="inventory_number" type="text" name="inventory_number" value="{{ old('inventory_number') }}" placeholder="e.g. INV-GA-001"
                                class="asset-input" />
                            @error('inventory_number') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="category_id" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Category <span class="text-error-500">*</span></label>
                            <select id="category_id" name="category_id" id="ga_category_id" required
                                class="asset-input">
                                <option value="">Select Category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="subcategory_id" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Subcategory</label>
                            <select id="subcategory_id" name="subcategory_id" id="ga_subcategory_id"
                                class="asset-input">
                                <option value="">Select Subcategory</option>
                                @foreach($subcategories as $sub)
                                    <option value="{{ $sub->id }}" {{ old('subcategory_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                                @endforeach
                            </select>
                            @error('subcategory_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="brand" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Brand</label>
                            <input id="brand" type="text" name="brand" value="{{ old('brand') }}" placeholder="e.g. Toyota"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="model" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Model</label>
                            <input id="model" type="text" name="model" value="{{ old('model') }}" placeholder="e.g. Innova Reborn"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="serial_number" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Serial Number</label>
                            <input id="serial_number" type="text" name="serial_number" value="{{ old('serial_number') }}" placeholder="e.g. SN-XYZ-12345"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="status" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Status <span class="text-error-500">*</span></label>
                            <select id="status" name="status" required
                                class="asset-input">
                                @foreach($statuses as $status)
                                    <option value="{{ $status }}" {{ old('status', 'Available') == $status ? 'selected' : '' }}>{{ $status }}</option>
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
                            <label for="acquisition_year" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Acquisition Year</label>
                            <input id="acquisition_year" type="number" name="acquisition_year" value="{{ old('acquisition_year', date('Y')) }}"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="acquisition_source" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Acquisition Source</label>
                            <select id="acquisition_source" name="acquisition_source" required
                                class="asset-input">
                                <option value="Pembelian" {{ old('acquisition_source', 'Pembelian') == 'Pembelian' ? 'selected' : '' }}>Purchase</option>
                                <option value="Hibah" {{ old('acquisition_source') == 'Hibah' ? 'selected' : '' }}>Grant</option>
                                <option value="Sewa" {{ old('acquisition_source') == 'Sewa' ? 'selected' : '' }}>Lease</option>
                                <option value="Lainnya" {{ old('acquisition_source') == 'Lainnya' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div>
                            <label for="purchase_date" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Purchase Date <span class="text-error-500">*</span></label>
                            <input id="purchase_date" type="date" name="purchase_date" value="{{ old('purchase_date', date('Y-m-d')) }}" required
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="vendor_name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Vendor Name</label>
                            <input id="vendor_name" type="text" name="vendor_name" value="{{ old('vendor_name') }}" placeholder="e.g. Astra International"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="invoice_number" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Invoice Number</label>
                            <input id="invoice_number" type="text" name="invoice_number" value="{{ old('invoice_number') }}" placeholder="e.g. INV-12345"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="purchase_price" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Purchase Price (Rp) <span class="text-error-500">*</span></label>
                            <input id="purchase_price" type="number" step="0.01" name="purchase_price" value="{{ old('purchase_price') }}" required placeholder="e.g. 300000000"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="additional_cost" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Additional Cost (Rp)</label>
                            <input id="additional_cost" type="number" step="0.01" name="additional_cost" value="{{ old('additional_cost', 0) }}" placeholder="e.g. 5000000"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="warranty_period_month" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Warranty (Months)</label>
                            <input id="warranty_period_month" type="number" name="warranty_period_month" value="{{ old('warranty_period_month') }}" placeholder="e.g. 36"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="warranty_expiry_date" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Warranty Expiry Date</label>
                            <input id="warranty_expiry_date" type="date" name="warranty_expiry_date" value="{{ old('warranty_expiry_date') }}"
                                class="asset-input" />
                        </div>
                    </div>
                </div>

                <!-- Optional vehicle specifications -->
                <div class="space-y-3 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Vehicle Details (Optional)</h3>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Plate</label>
                            <input type="text" name="vehicle[license_plate]" value="{{ old('vehicle.license_plate') }}" placeholder="e.g. B 1234 ABC"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Chassis Number</label>
                            <input type="text" name="vehicle[chassis_number]" value="{{ old('vehicle.chassis_number') }}" placeholder="Enter chassis number"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Engine Number</label>
                            <input type="text" name="vehicle[engine_number]" value="{{ old('vehicle.engine_number') }}" placeholder="Enter engine number"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">BPKB Number</label>
                            <input type="text" name="vehicle[bpkb_number]" value="{{ old('vehicle.bpkb_number') }}" placeholder="Enter BPKB number"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">STNK Number</label>
                            <input type="text" name="vehicle[stnk_number]" value="{{ old('vehicle.stnk_number') }}" placeholder="Enter STNK number"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Annual Vehicle Tax Due</label>
                            <input type="date" name="vehicle[tax_due_date]" value="{{ old('vehicle.tax_due_date') }}"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Plate Renewal Due</label>
                            <input type="date" name="vehicle[plate_expiry_date]" value="{{ old('vehicle.plate_expiry_date') }}"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Last Service Date</label>
                            <input type="date" name="vehicle[last_service_date]" value="{{ old('vehicle.last_service_date') }}"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Last Odometer Reading (km)</label>
                            <input type="number" name="vehicle[last_odometer]" value="{{ old('vehicle.last_odometer') }}" placeholder="e.g. 50000"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Insurance Policy Number</label>
                            <input type="text" name="vehicle[insurance_policy_number]" value="{{ old('vehicle.insurance_policy_number') }}" placeholder="Enter policy number"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Insurance Expiry Date</label>
                            <input type="date" name="vehicle[insurance_expiry_date]" value="{{ old('vehicle.insurance_expiry_date') }}"
                                class="asset-input" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Fuel Consumption (km/l)</label>
                            <input type="number" step="0.1" name="vehicle[fuel_consumption]" value="{{ old('vehicle.fuel_consumption') }}" placeholder="e.g. 12.5"
                                class="asset-input" />
                        </div>
                    </div>
                </div>

                <!-- Media -->
                <div class="space-y-3">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Asset Media</h3>
                    <div>
                        <label for="image" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Asset Image</label>
                        <input id="image" type="file" name="image" accept="image/*"
                            class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400" />
                    </div>
                </div>

                <!-- Form actions -->
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <a href="{{ route('ga-assets.index') }}" class="inline-flex justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                            Cancel
                        </a>
                        <button type="submit" class="asset-primary">
                            Save GA Asset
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
