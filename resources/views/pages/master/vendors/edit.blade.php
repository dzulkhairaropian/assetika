@extends('layouts.app', ['title' => 'Edit Vendor'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Vendor" :items="[['label' => 'Vendors', 'url' => route('vendors.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update supplier contact, tax compliance, or banking details for <strong class="text-gray-900 dark:text-white">{{ $vendor->name }}</strong>.
            </p>
            <a href="{{ route('vendors.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Vendors
            </a>
        </div>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('vendors.update', $vendor) }}" method="POST" enctype="multipart/form-data" class="asset-form">
            @csrf
            @method('PUT')

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card 1: Vendor Profile --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="building-2" aria-hidden="true"></i>Vendor Company Profile</h2>
                        <p class="ui-meta mt-1">Legal entity title, account manager, and communication channels</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Vendor Company Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name', $vendor->name) }}" placeholder="e.g. PT Synnex Metrodata Indonesia" required
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="contact_person" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Contact Person (PIC / Sales)
                            </label>
                            <input id="contact_person" type="text" name="contact_person" value="{{ old('contact_person', $vendor->contact_person) }}" placeholder="e.g. Budi Santoso"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="email" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Official Email
                            </label>
                            <input id="email" type="email" name="email" value="{{ old('email', $vendor->email) }}" placeholder="sales@vendor.com"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="phone" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Phone / Hotline
                            </label>
                            <input id="phone" type="text" name="phone" value="{{ old('phone', $vendor->phone) }}" placeholder="+62 21 5551234"
                                class="asset-input" />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="website" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Website Portal
                            </label>
                            <input id="website" type="url" name="website" value="{{ old('website', $vendor->website) }}" placeholder="https://www.vendor.com"
                                class="asset-input" />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="address" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Office / Workshop Address
                            </label>
                            <textarea id="address" name="address" rows="3" placeholder="Full street address, district, and postal code..."
                                class="asset-input">{{ old('address', $vendor->address) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Tax & Banking Credentials --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="receipt" aria-hidden="true"></i>Tax & Banking Information</h2>
                        <p class="ui-meta mt-1">NPWP compliance, NIB licensing, and settlement bank accounts</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div>
                            <label for="npwp_number" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                NPWP Number
                            </label>
                            <input id="npwp_number" type="text" name="npwp_number" value="{{ old('npwp_number', $vendor->npwp_number) }}" placeholder="00.000.000.0-000.000"
                                class="asset-input font-mono" />
                        </div>

                        <div>
                            <label for="npwp_name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                NPWP Registered Name
                            </label>
                            <input id="npwp_name" type="text" name="npwp_name" value="{{ old('npwp_name', $vendor->npwp_name) }}" placeholder="Name as registered on tax document"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="nib" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                NIB (Nomor Induk Berusaha)
                            </label>
                            <input id="nib" type="text" name="nib" value="{{ old('nib', $vendor->nib) }}" placeholder="e.g. 812000000000"
                                class="asset-input font-mono" />
                        </div>

                        <div>
                            <label for="npwp_photo" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                NPWP Document (PDF / Image)
                            </label>
                            <input id="npwp_photo" type="file" name="npwp_photo" accept=".jpg,.jpeg,.png,.pdf"
                                class="block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-950/30 dark:file:text-brand-400" />
                            @if($vendor->npwp_photo)
                                <p class="mt-1 text-theme-xs text-brand-600 dark:text-brand-400">Current doc attached: {{ basename($vendor->npwp_photo) }}</p>
                            @endif
                        </div>

                        <div>
                            <label for="bank_name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Bank Name
                            </label>
                            <input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name', $vendor->bank_name) }}" placeholder="e.g. Bank Central Asia (BCA)"
                                class="asset-input" />
                        </div>

                        <div>
                            <label for="bank_account_number" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Bank Account Number
                            </label>
                            <input id="bank_account_number" type="text" name="bank_account_number" value="{{ old('bank_account_number', $vendor->bank_account_number) }}" placeholder="e.g. 1234567890"
                                class="asset-input font-mono" />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="bank_account_holder" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Bank Account Holder Name
                            </label>
                            <input id="bank_account_holder" type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $vendor->bank_account_holder) }}" placeholder="Name matching bank passbook"
                                class="asset-input" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Update Vendor" :cancel="route('vendors.index')" />
            </div>
        </form>
    </div>
@endsection
