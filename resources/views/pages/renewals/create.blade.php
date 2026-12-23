@extends('layouts.app', ['title' => 'Add Renewal Item'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Add Renewal Item" :items="[['label' => 'Expiry & Renewals', 'url' => route('renewals.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Register a new domain, SSL certificate, software subscription, or tax schedule for automated expiry tracking.
            </p>
            <a href="{{ route('renewals.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Renewals
            </a>
        </div>

        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form action="{{ route('renewals.store') }}" method="POST" class="asset-form">
            @csrf

            {{-- Main Form Column --}}
            <div class="space-y-4">
                {{-- Card: General Information --}}
                <div class="asset-panel">
                    <div>
                        <h2 class="asset-heading"><i data-lucide="calendar-clock" aria-hidden="true"></i>Renewal Item Profile</h2>
                        <p class="ui-meta mt-1">Target service name, tracking classification, and accountable person</p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-4 gap-y-4 lg:grid-cols-2">
                        <div class="lg:col-span-2">
                            <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Item / Domain / License Name <span class="text-error-500">*</span>
                            </label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. SSL Wildcard *.domain.co.id / Google Workspace Renewal"
                                class="asset-input" />
                            @error('name') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="type" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Renewal Type <span class="text-error-500">*</span>
                            </label>
                            <select id="type" name="type" required
                                class="asset-input">
                                <option value="ssl_certificate" {{ old('type') == 'ssl_certificate' ? 'selected' : '' }}>SSL Certificate</option>
                                <option value="domain" {{ old('type') == 'domain' ? 'selected' : '' }}>Web Domain</option>
                                <option value="license" {{ old('type') == 'license' ? 'selected' : '' }}>Software License</option>
                                <option value="vehicle_tax" {{ old('type') == 'vehicle_tax' ? 'selected' : '' }}>GA Vehicle Tax</option>
                                <option value="vehicle_insurance" {{ old('type') == 'vehicle_insurance' ? 'selected' : '' }}>GA Vehicle Insurance</option>
                                <option value="custom" {{ old('type') == 'custom' ? 'selected' : '' }}>Custom / Other</option>
                            </select>
                            @error('type') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-form.searchable-select
                                name="responsible_user_id"
                                label="Responsible PIC / User"
                                :options="$users->map(fn($u) => ['id' => $u->id, 'text' => $u->name])->toArray()"
                                :selected="old('responsible_user_id')"
                                placeholder="Select Responsible User" input-class="asset-input" />
                        </div>

                        <div>
                            <x-form.date-picker
                                id="expiration_date"
                                name="expiration_date"
                                label="Expiration Target Date"
                                placeholder="Select expiration date"
                                defaultDate="{{ old('expiration_date') }}"
                            />
                            @error('expiration_date') <p class="mt-1 text-xs text-error-700 dark:text-error-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="reminder_days_before" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Reminder Notice Window (Days)
                            </label>
                            <input id="reminder_days_before" type="number" name="reminder_days_before" value="{{ old('reminder_days_before', 30) }}" min="1" max="180"
                                class="asset-input" />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="notes" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Notes & Instructions
                            </label>
                            <textarea id="notes" name="notes" rows="3" placeholder="Vendor portal credentials, registrar account, or payment terms..."
                                class="asset-input">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions & Financials --}}
            <div class="space-y-4 lg:sticky lg:top-24">
                <x-common.form-actions submit="Save Renewal Item" :cancel="route('renewals.index')" />

                {{-- Cost & Status Card --}}
                <div class="asset-panel">
                    <div class="mb-4 flex items-center gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <i data-lucide="dollar-sign" class="w-4 h-4 text-emerald-500"></i>
                        <h3 class="asset-heading">Budget & State</h3>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Estimated Renewal Cost
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">Rp</span>
                                <input type="number" step="0.01" name="cost" value="{{ old('cost') }}" placeholder="0.00"
                                    class="asset-input pl-9 pr-3 font-mono" />
                            </div>
                        </div>

                        <div>
                            <label for="status" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">
                                Initial Status
                            </label>
                            <select id="status" name="status" class="asset-input">
                                <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>Active Schedule</option>
                                <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>Pending Payment</option>
                                <option value="expired" {{ old('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
