@extends('layouts.app', ['title' => 'Expiry & Renewal Tracker'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Expiry & Renewal Tracker" />

        <p class="-mt-3 ui-muted">
            Track expiration dates for SSL certificates, domains, software licenses, and GA vehicle taxes.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        {{-- Main Table Container (Exact Asset Index Layout) --}}
        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search renewals"
                :filter-keys="['type', 'status']" :sorts="['name' => 'Item Name', 'type' => 'Renewal Scope / Type', 'expiration_date' => 'Expiration Target', 'cost' => 'Renewal Cost', 'status' => 'Status']">
                <x-slot:actions>
                    <a href="{{ route('renewals.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Renewal Item</a>
                </x-slot:actions>
                <x-slot:summary><span class="ui-meta tabular-nums max-sm:hidden">{{ number_format($renewals->total()) }} {{ Str::plural('record', $renewals->total()) }}</span></x-slot:summary>
                <label class="asset-field">Renewal Type
                    <select name="type" class="asset-input">
                        <option value="">All Renewal Types</option>
                        <option value="ssl_certificate" {{ request('type') == 'ssl_certificate' ? 'selected' : '' }}>SSL Certificate</option>
                        <option value="domain" {{ request('type') == 'domain' ? 'selected' : '' }}>Web Domain</option>
                        <option value="license" {{ request('type') == 'license' ? 'selected' : '' }}>Software License</option>
                        <option value="vehicle_tax" {{ request('type') == 'vehicle_tax' ? 'selected' : '' }}>GA Vehicle Tax</option>
                        <option value="vehicle_insurance" {{ request('type') == 'vehicle_insurance' ? 'selected' : '' }}>GA Vehicle Insurance</option>
                        <option value="custom" {{ request('type') == 'custom' ? 'selected' : '' }}>Custom / Other</option>
                    </select>
                </label>
                <label class="asset-field">Status
                    <select name="status" class="asset-input">
                        <option value="">All statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </label>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="name" label="Item Name" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="type" label="Renewal Scope / Type" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="expiration_date" label="Expiration Target" />
                            </th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Responsible User</th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="cost" label="Renewal Cost" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="status" label="Status" />
                            </th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($renewals as $item)
                            @php
                                $color = match($item->status) {
                                    'active' => 'success',
                                    'expired' => 'danger',
                                    default => 'warning',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition-colors duration-150">
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 font-bold dark:text-white">
                                    {{ $item->name }}
                                </td>
                                <td data-label="Renewal Scope / Type">
                                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-theme-xs font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400 uppercase font-mono">
                                        {{ str_replace('_', ' ', $item->type) }}
                                    </span>
                                </td>
                                <td class="font-mono" data-label="Expiration Target">
                                    <span class="{{ $item->expiration_date->isPast() ? 'text-rose-600 font-bold' : ($item->expiration_date->diffInDays(now()) <= $item->reminder_days_before ? 'text-amber-600 font-bold' : 'text-gray-700 dark:text-gray-300') }}">
                                        {{ $item->expiration_date->format('d M Y') }}
                                    </span>
                                </td>
                                <td class="font-medium text-gray-800 dark:text-gray-200" data-label="Responsible User">
                                    {{ $item->responsibleUser->name ?? '—' }}
                                </td>
                                <td class="font-mono text-gray-700 dark:text-gray-300" data-label="Renewal Cost">
                                    {{ $item->cost ? 'Rp ' . number_format($item->cost, 0, ',', '.') : '—' }}
                                </td>
                                <td data-label="Status">
                                    <x-ui.badge :color="$color" variant="light" size="sm">
                                        {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                                    </x-ui.badge>
                                </td>
                                <td class="asset-wide ui-directory-actions text-end">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('renewals.edit', $item) }}"
                                           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-gray-200 bg-white text-gray-500 shadow-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition"
                                           title="Edit Renewal">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" variant="activity" title="No renewal items"
                                description="Track upcoming renewals for domains, licenses and vehicle taxes."
                                action-label="Add Renewal Item" :action-href="route('renewals.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$renewals" :sizes="[10, 15, 25, 50, 100]" />
        </div>
    </div>
@endsection
