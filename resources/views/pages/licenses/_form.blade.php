<form action="{{ $editing ? route('licenses.update', $license) : route('licenses.store') }}" method="POST" class="asset-form">
    @csrf
    @if($editing)
        @method('PUT')
    @endif

    {{-- Left Column: Core Cards --}}
    <div class="space-y-4">
        {{-- Card 1: License Agreement Details --}}
        <div class="asset-panel">
            <div>
                        <h2 class="asset-heading"><i data-lucide="key" aria-hidden="true"></i>License Identification</h2>
                        <p class="ui-meta mt-1">Company, software and activation details</p>
                    </div>

            <div class="grid grid-cols-1 gap-x-4 gap-y-3 lg:grid-cols-2">
                <div>
                    <label for="license_tag" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Tag {{ $editing ? '*' : '(automatic if blank)' }}</label>
                    <input id="license_tag" @required($editing) type="text" name="license_tag" value="{{ old('license_tag', $license->license_tag) }}" placeholder="Auto-generated, e.g. DB/LIC/261215/001" maxlength="255"
                        class="asset-input font-mono" />
                    @error('license_tag') <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-form.searchable-select name="company_id" label="Operating Company" :options="$companyOpts" :selected="old('company_id', $editing ? $license->company_id : auth()->user()?->company_id)" placeholder="Select Company" required="true" input-class="asset-input" />
                    @error('company_id') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                </div>
                <div class="lg:col-span-2">
                    <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Software Name <span class="text-error-500">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name', $license->name) }}" placeholder="e.g. Microsoft 365 Business Premium" required
                        class="asset-input" />
                    @error('name') <p class="mt-1 text-xs text-error-500 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-form.searchable-select name="manufacturer" label="Manufacturer / Brand" :options="$brandOpts" :selected="old('manufacturer', $license->manufacturer)" placeholder="Select Brand" input-class="asset-input" />
                </div>

                <div>
                    <label for="license_email" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Email Account</label>
                    <input id="license_email" type="email" name="license_email" value="{{ old('license_email', $license->license_email) }}" placeholder="licenses@company.com"
                        class="asset-input" />
                </div>

                <div class="lg:col-span-2">
                    <label for="product_key" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Product Key / Serial</label>
                    <x-product-key :editable="true" :value="old('product_key', $license->product_key)" />
                </div>

                @unless($editing)
                    <div class="lg:col-span-2">
                        <x-form.searchable-select name="asset_id" label="Check Out First Seat to Asset (Optional)" :options="$assetOpts" :selected="old('asset_id')" placeholder="Select Hardware" input-class="asset-input" />
                    </div>
                @endunless

                <div class="lg:col-span-2">
                    <label for="notes" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Notes & Remarks</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Additional notes, tenant ID, or deployment restrictions..."
                        class="asset-input">{{ old('notes', $license->notes) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Actions & Term/Seats --}}
    <div class="space-y-4 xl:self-start xl:sticky xl:top-20">
        <div class="asset-panel">
            <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <i data-lucide="send" class="w-4 h-4 text-brand-500"></i>
                    <h3 class="asset-heading">Form Actions</h3>
                </div>
                <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-theme-xs font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                    {{ $editing ? 'Editing' : 'New License' }}
                </span>
            </div>

            <div class="space-y-2.5">
                <button type="submit" class="asset-primary w-full">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    {{ $editing ? 'Update License' : 'Save License' }}
                </button>

                @unless($editing)
                <button type="submit" name="create_another" value="1" class="asset-action w-full">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    Save & Add Another
                </button>
                @endunless

                <a href="{{ $editing ? route('licenses.show', $license) : route('licenses.index') }}" class="asset-action w-full">
                    Cancel
                </a>
            </div>
        </div>

        {{-- Seats & Expiration Card --}}
        <div class="asset-panel">
            <div class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-500"></i>
                <h3 class="asset-heading">Seats & Validity</h3>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="seats" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Total Seats <span class="text-error-500">*</span></label>
                    <input id="seats" type="number" name="seats" value="{{ old('seats', $license->seats ?? 1) }}" min="1" required
                        class="asset-input" />
                    @error('seats') <p class="mt-1 text-xs text-error-500 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-form.date-picker
                        id="purchase_date"
                        name="purchase_date"
                        label="Purchase Date"
                        placeholder="Select purchase date"
                        defaultDate="{{ old('purchase_date', $license->purchase_date?->format('Y-m-d')) }}"
                    />
                    @error('purchase_date') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-form.date-picker
                        id="expiration_date"
                        name="expiration_date"
                        label="Expiration Date"
                        placeholder="Select expiration date"
                        defaultDate="{{ old('expiration_date', $license->expiration_date?->format('Y-m-d')) }}"
                    />
                    @error('expiration_date') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="purchase_cost" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Purchase Cost</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">Rp</span>
                        <input type="number" id="purchase_cost" name="purchase_cost" value="{{ old('purchase_cost', $license->purchase_cost) }}" min="0" step="0.01" placeholder="0.00"
                            class="asset-input pl-9 pr-3 font-mono" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
