<form action="{{ $editing ? route('licenses.update', $license) : route('licenses.store') }}" method="POST" class="grid gap-4 xl:grid-cols-[minmax(0,1.75fr)_360px]">
    @csrf
    @if($editing)
        @method('PUT')
    @endif

    {{-- Left Column: Core Cards --}}
    <div class="space-y-4">
        {{-- Card 1: License Agreement Details --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 md:p-5 shadow-sm">
            <div class="mb-5 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <i data-lucide="key" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">License Identification</h3>
                        <p class="text-[11px] text-gray-400">Company, software and activation details</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-x-6 gap-y-3 lg:grid-cols-2">
                <div>
                    <label for="license_tag" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Tag {{ $editing ? '*' : '(automatic if blank)' }}</label>
                    <input id="license_tag" @required($editing) type="text" name="license_tag" value="{{ old('license_tag', $license->license_tag) }}" placeholder="Auto-generated, e.g. DB/LIC/261215/001" maxlength="255"
                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 font-mono text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                    @error('license_tag') <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-form.searchable-select name="company_id" label="Operating Company" :options="$companyOpts" :selected="old('company_id', $editing ? $license->company_id : auth()->user()?->company_id)" placeholder="Select Company" required="true" />
                    @error('company_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                </div>
                <div class="lg:col-span-2">
                    <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Software Name <span class="text-error-500">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name', $license->name) }}" placeholder="e.g. Microsoft 365 Business Premium" required
                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                    @error('name') <p class="mt-1 text-xs text-error-500 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-form.searchable-select name="manufacturer" label="Manufacturer / Brand" :options="$brandOpts" :selected="old('manufacturer', $license->manufacturer)" placeholder="Select Brand" />
                </div>

                <div>
                    <label for="license_email" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">License Email Account</label>
                    <input id="license_email" type="email" name="license_email" value="{{ old('license_email', $license->license_email) }}" placeholder="licenses@company.com"
                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                </div>

                <div class="lg:col-span-2">
                    <label for="product_key" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Product Key / Serial</label>
                    <input id="product_key" type="text" name="product_key" value="{{ old('product_key', $license->product_key) }}" placeholder="XXXXX-XXXXX-XXXXX-XXXXX-XXXXX"
                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs font-mono text-gray-800 placeholder:font-sans focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                </div>

                @unless($editing)
                    <div class="lg:col-span-2">
                        <x-form.searchable-select name="asset_id" label="Check Out First Seat to Asset (Optional)" :options="$assetOpts" :selected="old('asset_id')" placeholder="Select Hardware" />
                    </div>
                @endunless

                <div class="lg:col-span-2">
                    <label for="notes" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Notes & Remarks</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Additional notes, tenant ID, or deployment restrictions..."
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition">{{ old('notes', $license->notes) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Actions & Term/Seats --}}
    <div class="space-y-4 xl:self-start xl:sticky xl:top-20">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 shadow-sm">
            <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <i data-lucide="send" class="w-4 h-4 text-brand-500"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white">Form Actions</h3>
                </div>
                <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                    {{ $editing ? 'Editing' : 'New License' }}
                </span>
            </div>

            <div class="space-y-2.5">
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-xs font-semibold text-white shadow-sm shadow-brand-500/20 hover:bg-brand-600 active:scale-[0.98] transition">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    {{ $editing ? 'Update License' : 'Save License' }}
                </button>

                @unless($editing)
                <button type="submit" name="create_another" value="1" class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-brand-500/30 bg-brand-50/50 px-4 py-2 text-xs font-semibold text-brand-600 hover:bg-brand-100/60 active:scale-[0.98] dark:bg-brand-950/20 dark:text-brand-400 transition">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    Save & Add Another
                </button>
                @endunless

                <a href="{{ $editing ? route('licenses.show', $license) : route('licenses.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-transparent px-4 py-2 text-xs font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white transition">
                    Cancel
                </a>
            </div>
        </div>

        {{-- Seats & Expiration Card --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 shadow-sm">
            <div class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-500"></i>
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white">Seats & Validity</h3>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="seats" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Total Seats <span class="text-error-500">*</span></label>
                    <input id="seats" type="number" name="seats" value="{{ old('seats', $license->seats ?? 1) }}" min="1" required
                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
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
                    @error('purchase_date') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-form.date-picker
                        id="expiration_date"
                        name="expiration_date"
                        label="Expiration Date"
                        placeholder="Select expiration date"
                        defaultDate="{{ old('expiration_date', $license->expiration_date?->format('Y-m-d')) }}"
                    />
                    @error('expiration_date') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="purchase_cost" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Purchase Cost</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">Rp</span>
                        <input type="number" id="purchase_cost" name="purchase_cost" value="{{ old('purchase_cost', $license->purchase_cost) }}" min="0" step="0.01" placeholder="0.00"
                            class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 pl-9 pr-3 text-xs font-mono text-gray-800 placeholder:font-sans focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
