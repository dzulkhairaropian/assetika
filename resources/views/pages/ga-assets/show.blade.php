@extends('layouts.app', ['title' => 'General Affairs Asset Details'])

@section('content')
    @php
        $statusColor = match (strtolower((string) $asset->status)) {
            'available' => 'success',
            'deployed', 'in use' => 'primary',
            'in repair' => 'warning',
            default => 'secondary',
        };
        $taxDue = $asset->vehicle?->tax_due_date && $asset->vehicle->tax_due_date <= today()->addDays(30);
        $warrantyExpiring = $asset->warranty_expiry_date && $asset->warranty_expiry_date->between(today(), today()->addDays(30));
    @endphp
    <div class="space-y-4" x-data="{ activeTab: 'details', checkoutOpen: false, checkinOpen: false, maintOpen: false, renewTaxOpen: false }">
        <x-common.page-breadcrumb pageTitle="General Affairs Asset Details" :items="[['label' => 'GA Assets', 'url' => route('ga-assets.index')]]" />

        <p class="-mt-3 ui-muted">
            Asset specifications, assignment history, maintenance, and vehicle records.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif

        <!-- Header Card -->
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-500 dark:bg-brand-500/10">
                        <i data-lucide="briefcase" class="h-5 w-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="font-mono text-xl font-semibold text-gray-900 dark:text-white">{{ $asset->asset_code }}</h1>
                            <x-ui.badge :color="$statusColor" variant="light" size="sm">{{ $asset->status }}</x-ui.badge>
                            @if($taxDue)
                                <x-ui.badge color="warning" variant="light" size="sm" lucideIcon="alert-triangle">Vehicle Tax Due</x-ui.badge>
                            @endif
                            @if($warrantyExpiring)
                                <x-ui.badge color="info" variant="light" size="sm" lucideIcon="shield-alert">Warranty Expiring</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $asset->name }} · {{ $asset->category?->name ?? 'General' }} · Qty {{ $asset->qty }}@if($asset->vehicle?->license_plate) · {{ $asset->vehicle->license_plate }}@endif</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3 xl:border-t-0 xl:pt-0 dark:border-gray-800">
                    <a href="{{ route('ga-assets.edit', $asset) }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                        <i data-lucide="edit-3" class="h-3.5 w-3.5"></i>
                        Edit
                    </a>
                    
                    @if($asset->status === 'Available')
                        <button type="button" @click="checkoutOpen = true" class="asset-primary">
                            <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                            Checkout
                        </button>
                    @elseif(in_array($asset->status, ['Deployed', 'In Use', 'In Repair']))
                        <button type="button" @click="checkinOpen = true" class="asset-primary">
                            <i data-lucide="log-in" class="h-3.5 w-3.5"></i>
                            Checkin
                        </button>
                    @endif
                    
                    @if($asset->vehicle)
                        <button type="button" @click="renewTaxOpen = true" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-800">
                            <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                            Renew Vehicle Tax
                        </button>
                    @endif

                    <button type="button" @click="maintOpen = true" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-900/40 dark:bg-amber-950/20 dark:text-amber-300">
                        <i data-lucide="wrench" class="h-3.5 w-3.5"></i>
                        Maintenance
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Sidebar Info -->
            <div class="space-y-4 lg:col-span-1">
                <!-- Current Assignment -->
                <div class="asset-surface p-4">
                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Current Assignment</h3>
                    @if($asset->currentHolder)
                        <div class="space-y-2">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                                    <i data-lucide="user" class="h-4 w-4"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $asset->currentHolder->name }}</p>
                                    <p class="ui-meta">{{ $asset->currentHolder->email }}</p>
                                </div>
                            </div>
                            @php
                                $lastAssignment = $asset->assignments->whereNull('returned_at')->first();
                            @endphp
                            <div class="border-t border-gray-100 pt-2 dark:border-gray-800">
                                <div>
                                    <p class="text-theme-xs font-medium uppercase text-gray-400">Assigned at</p>
                                    <p class="text-xs font-medium text-gray-800 dark:text-gray-200">
                                        {{ $lastAssignment && $lastAssignment->assigned_at ? $lastAssignment->assigned_at->format('d M Y, H:i') : '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <i data-lucide="user-minus" aria-hidden="true" class="h-4 w-4"></i>
                            <span>Not currently assigned</span>
                        </div>
                    @endif
                </div>

                <!-- Quick Specs -->
                <div class="asset-surface p-4">
                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-400">General Info</h3>
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-500">Category</span>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $asset->category->name ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-500">Subcategory</span>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $asset->subcategory->name ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-500">Serial Number</span>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $asset->serial_number ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-500">Warranty Expiry</span>
                            <span class="font-medium {{ $asset->warranty_expiry_date?->isPast() ? 'text-red-700 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                                {{ $asset->warranty_expiry_date?->format('d M Y') ?? '-' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="lg:col-span-2">
                <div class="asset-surface">
                    <!-- Tabs Navigation -->
                    <div class="border-b border-gray-100 p-3 dark:border-gray-800 sm:p-4">
                        <nav class="flex overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-900 [&::-webkit-scrollbar]:h-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-gray-200 dark:[&::-webkit-scrollbar-thumb]:bg-gray-600 [&::-webkit-scrollbar-track]:bg-white dark:[&::-webkit-scrollbar-track]:bg-transparent">
                            <button @click="activeTab = 'details'"
                                :class="activeTab === 'details' ? 'bg-white text-gray-900 shadow-sm dark:bg-white/5 dark:text-white font-semibold' : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors duration-200 ease-in-out">
                                Details
                            </button>
                            @if($asset->vehicle)
                                <button @click="activeTab = 'vehicle'"
                                    :class="activeTab === 'vehicle' ? 'bg-white text-gray-900 shadow-sm dark:bg-white/5 dark:text-white font-semibold' : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors duration-200 ease-in-out">
                                    Vehicle Specs
                                </button>
                            @endif
                            <button @click="activeTab = 'history'"
                                :class="activeTab === 'history' ? 'bg-white text-gray-900 shadow-sm dark:bg-white/5 dark:text-white font-semibold' : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors duration-200 ease-in-out">
                                Movement History
                            </button>
                            <button @click="activeTab = 'maintenance'"
                                :class="activeTab === 'maintenance' ? 'bg-white text-gray-900 shadow-sm dark:bg-white/5 dark:text-white font-semibold' : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors duration-200 ease-in-out">
                                Maintenance
                            </button>
                        </nav>
                    </div>

                    <!-- Tabs Content -->
                    <div class="p-4">
                        <!-- Details Tab -->
                        <div x-show="activeTab === 'details'" class="space-y-4" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1">
                            <!-- Product Info -->
                            <div>
                                <h4 class="mb-3 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-gray-400">
                                    Product Information
                                </h4>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Brand & Model</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->brand }} {{ $asset->model }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Inventory Number</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->inventory_number ?? '-' }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Financial Data -->
                            <div>
                                <h4 class="mb-3 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-gray-400">
                                    Financial Data
                                </h4>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Purchase Date</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->purchase_date?->format('d M Y') ?? '-' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Purchase Cost</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">Rp {{ number_format($asset->purchase_price, 0, ',', '.') }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Additional Cost</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">Rp {{ number_format($asset->additional_cost, 0, ',', '.') }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20 col-span-full">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Total Investment Value</p>
                                        <p class="mt-0.5 text-sm font-bold text-brand-600 dark:text-brand-400">Rp {{ number_format($asset->total_asset_value, 0, ',', '.') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab: Vehicle Specifications -->
                        @if($asset->vehicle)
                            <div x-show="activeTab === 'vehicle'" class="space-y-4" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1">
                                <h4 class="mb-3 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-gray-400">
                                    Vehicle Technical Data
                                </h4>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">License Plate</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->vehicle->license_plate ?? '-' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Chassis Number</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->vehicle->chassis_number ?? '-' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Engine Number</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->vehicle->engine_number ?? '-' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Fuel Consumption</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->vehicle->fuel_consumption ? $asset->vehicle->fuel_consumption . ' km/l' : '-' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Annual Vehicle Tax Due</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->vehicle->tax_due_date ? $asset->vehicle->tax_due_date->format('d M Y') : '-' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">License Plate Renewal Due</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->vehicle->plate_expiry_date ? $asset->vehicle->plate_expiry_date->format('d M Y') : '-' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-800/20">
                                        <p class="text-theme-xs font-medium uppercase text-gray-400">Last Odometer</p>
                                        <p class="mt-0.5 text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $asset->vehicle->last_odometer ? number_format($asset->vehicle->last_odometer) . ' km' : '-' }}</p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Tab: History -->
                        <div x-show="activeTab === 'history'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1">
                            <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-800">
                                <table class="asset-grid ui-table ui-directory">
                                    <thead>
                                        <tr>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Employee</th>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Assigned</th>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Returned</th>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Return Cond.</th>
                                            <th class="text-right font-semibold uppercase tracking-wider text-gray-400" scope="col">Handover</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        @forelse($asset->assignments as $assign)
                                            <tr>
                                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 font-semibold">
                                                    {{ $assign->user->name ?? 'Unknown' }}
                                                </td>
                                                <td class="text-gray-500 dark:text-gray-400" data-label="Assigned">
                                                    {{ $assign->assigned_at ? $assign->assigned_at->format('d M Y, H:i') : '-' }}
                                                </td>
                                                <td class="text-gray-500 dark:text-gray-400" data-label="Returned">
                                                    {{ $assign->returned_at ? $assign->returned_at->format('d M Y, H:i') : '-' }}
                                                </td>
                                                <td class="text-gray-500 dark:text-gray-400" data-label="Return Cond.">
                                                    {{ $assign->condition_on_return ?? '-' }}
                                                </td>
                                                <td class="text-right" data-label="Handover">
                                                    <div class="flex flex-wrap justify-end gap-1.5">
                                                        <x-handover-pdf :href="route('ga-assets.bast', [$asset, $assign])" label="Handover PDF" class="rounded-md border border-gray-200 bg-white px-2 py-1 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300" preview />
                                                        @if($assign->returned_at)
                                                            <x-handover-pdf :href="route('ga-assets.bast', [$asset, $assign, 'document' => 'return'])" label="Return PDF" class="rounded-md border border-gray-200 bg-white px-2 py-1 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300" preview />
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr class="empty-row">
                                                <td colspan="5" class="px-4 py-8 text-center text-gray-400">No movement history.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Tab: Maintenance -->
                        <div x-show="activeTab === 'maintenance'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-1">
                            <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-800">
                                <table class="asset-grid ui-table ui-directory">
                                    <thead>
                                        <tr>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Type</th>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Scheduled</th>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Completed</th>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Cost</th>
                                            <th class="text-left font-semibold uppercase tracking-wider text-gray-400" scope="col">Vendor</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        @forelse($asset->maintenanceLogs as $log)
                                            <tr>
                                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 font-semibold">
                                                    {{ $log->type }}
                                                </td>
                                                <td class="text-gray-500 dark:text-gray-400" data-label="Scheduled">
                                                    {{ $log->scheduled_date ? $log->scheduled_date->format('d M Y') : '-' }}
                                                </td>
                                                <td class="text-gray-500 dark:text-gray-400" data-label="Completed">
                                                    {{ $log->completed_date ? $log->completed_date->format('d M Y') : '-' }}
                                                </td>
                                                <td class="font-bold text-gray-800 dark:text-white/90" data-label="Cost">
                                                    Rp {{ number_format($log->cost, 0, ',', '.') }}
                                                </td>
                                                <td class="text-gray-500 dark:text-gray-400" data-label="Vendor">
                                                    {{ $log->vendor ?? '-' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr class="empty-row">
                                                <td colspan="5" class="px-4 py-8 text-center text-gray-400">No maintenance logged.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- Checkout Modal -->
        <div x-show="checkoutOpen" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/50 p-4" style="display:none;">
            <div class="bg-white dark:bg-gray-900 rounded-xl max-w-md w-full p-5 space-y-4 shadow-xl border border-gray-200 dark:border-gray-800" @click.away="checkoutOpen = false">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Checkout GA Asset</h3>
                <form action="{{ route('ga-assets.checkout', $asset) }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="user_id" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Employee <span class="text-error-500">*</span></label>
                        <select id="user_id" name="user_id" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white">
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="assigned_at" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Date Assigned <span class="text-error-500">*</span></label>
                        <input id="assigned_at" type="datetime-local" name="assigned_at" value="{{ date('Y-m-d\TH:i') }}" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label for="checkout_evidence" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Checkout Evidence (Photo)</label>
                        <input id="checkout_evidence" type="file" name="checkout_evidence" accept="image/*" class="w-full text-xs text-gray-500" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent p-3 text-xs dark:bg-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="checkoutOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300">Cancel</button>
                        <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600">Assign Asset</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Checkin Modal -->
        <div x-show="checkinOpen" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/50 p-4" style="display:none;">
            <div class="bg-white dark:bg-gray-900 rounded-xl max-w-md w-full p-5 space-y-4 shadow-xl border border-gray-200 dark:border-gray-800" @click.away="checkinOpen = false">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Checkin GA Asset</h3>
                <form action="{{ route('ga-assets.checkin', $asset) }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="returned_at" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Date Returned <span class="text-error-500">*</span></label>
                        <input id="returned_at" type="datetime-local" name="returned_at" value="{{ date('Y-m-d\TH:i') }}" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label for="status" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Status After Checkin <span class="text-error-500">*</span></label>
                        <select id="status" name="status" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white">
                            <option value="Available">Available</option>
                            <option value="Broken">Broken</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div>
                        <label for="condition_on_return" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Condition on Return <span class="text-error-500">*</span></label>
                        <select id="condition_on_return" name="condition_on_return" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white">
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Damaged">Damaged</option>
                        </select>
                    </div>
                    <div>
                        <label for="checkin_evidence" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Checkin Evidence (Photo)</label>
                        <input id="checkin_evidence" type="file" name="checkin_evidence" accept="image/*" class="w-full text-xs text-gray-500" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent p-3 text-xs dark:bg-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="checkinOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300">Cancel</button>
                        <button type="submit" class="rounded-lg bg-warning-500 text-white px-4 py-2 text-xs font-semibold hover:bg-warning-600">Confirm Return</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Maintenance Modal -->
        <div x-show="maintOpen" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/50 p-4" style="display:none;">
            <div class="bg-white dark:bg-gray-900 rounded-xl max-w-md w-full p-5 space-y-4 shadow-xl border border-gray-200 dark:border-gray-800" @click.away="maintOpen = false">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Log Maintenance</h3>
                <form action="{{ route('ga-assets.maintenance', $asset) }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="type" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Maintenance Type <span class="text-error-500">*</span></label>
                        <select id="type" name="type" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white">
                            <option value="Repair">Repair</option>
                            <option value="Routine">Routine Service</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Cost (Rp) <span class="text-error-500">*</span></label>
                        <input type="number" name="cost" required placeholder="e.g. 500000" class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label for="vendor" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Vendor / Workshop</label>
                        <input id="vendor" type="text" name="vendor" placeholder="e.g. Auto2000" class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label for="scheduled_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Scheduled Date <span class="text-error-500">*</span></label>
                        <input id="scheduled_date" type="date" name="scheduled_date" value="{{ date('Y-m-d') }}" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label for="completed_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Completed Date (Optional)</label>
                        <input id="completed_date" type="date" name="completed_date" class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Notes / Details</label>
                        <textarea name="notes" rows="2" placeholder="Describe the repair details..." class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent p-3 text-xs dark:bg-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="maintOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300">Cancel</button>
                        <button type="submit" class="rounded-lg bg-info-500 text-white px-4 py-2 text-xs font-semibold hover:bg-info-600">Save Log</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Vehicle tax and plate renewal modal -->
        @if($asset->vehicle)
        <div x-show="renewTaxOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display: none;">
            <div class="bg-white dark:bg-gray-900 rounded-xl max-w-md w-full p-5 space-y-4 shadow-xl border border-gray-200 dark:border-gray-800" @click.away="renewTaxOpen = false">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Renew Vehicle Tax or Plate</h3>
                <form action="{{ route('ga-assets.renew-tax', $asset) }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="renewal_type" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Renewal Type <span class="text-error-500">*</span></label>
                        <select id="renewal_type" name="renewal_type" required class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white">
                            <option value="tax">Annual vehicle tax (1 year)</option>
                            <option value="plate">License plate (5 years)</option>
                            <option value="both">Vehicle tax and plate</option>
                        </select>
                    </div>
                    <div>
                        <label for="tax_due_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">New Tax Due Date</label>
                        <input id="tax_due_date" type="date" name="tax_due_date" value="{{ $asset->vehicle->tax_due_date ? $asset->vehicle->tax_due_date->copy()->addYear()->format('Y-m-d') : date('Y-m-d', strtotime('+1 year')) }}" class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label for="plate_expiry_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">New Plate Expiry Date</label>
                        <input id="plate_expiry_date" type="date" name="plate_expiry_date" value="{{ ($asset->vehicle->plate_expiry_date ?? $asset->vehicle->tax_due_date) ? ($asset->vehicle->plate_expiry_date ?? $asset->vehicle->tax_due_date)->copy()->addYears(5)->format('Y-m-d') : date('Y-m-d', strtotime('+5 years')) }}" class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label for="stnk_number" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">New Registration Number (Optional)</label>
                        <input id="stnk_number" type="text" name="stnk_number" value="{{ $asset->vehicle->stnk_number }}" placeholder="Registration number" class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Renewal Cost (Rp)</label>
                        <input type="number" name="cost" placeholder="e.g. 1500000" class="h-9 w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 text-xs dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                        <textarea name="notes" rows="2" placeholder="Receipt number or processing details..." class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent p-2.5 text-xs dark:bg-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="renewTaxOpen = false" class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300">Cancel</button>
                        <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600">Save Renewal</button>
                    </div>
                </form>
            </div>
        </div>
        @endif

    </div>
@endsection
