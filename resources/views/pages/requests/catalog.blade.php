@extends('layouts.app', ['title' => 'Request Catalog'])

@section('content')
<div class="space-y-4" x-data="{ catalogTab: @js(request('type') === 'consumable' ? 'consumable' : 'hardware') }">
    <x-common.page-breadcrumb pageTitle="Request Catalog" :items="[['label' => 'Asset Requests', 'url' => route('asset-requests.index')]]" />

    <p class="-mt-3 ui-muted">
        Browse available IT items, peripherals, and consumables, then submit a request for approval.
    </p>

    @if(session('success'))
        <x-ui.alert variant="success" message="{{ session('success') }}" />
    @endif
    @if(session('error'))
        <x-ui.alert variant="error" message="{{ session('error') }}" />
    @endif
    @if($errors->any())
        <x-ui.alert variant="error" :message="$errors->first()" />
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- Main Catalog Table Card --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="asset-surface">
                {{-- Card Header: Pill Tabs --}}
                <div class="border-b border-gray-100 p-3.5 dark:border-gray-800 sm:p-4">
                    <div class="flex max-w-full flex-wrap gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
                        <button type="button" :aria-pressed="catalogTab === 'hardware'" @click="catalogTab = 'hardware'"
                            :class="catalogTab === 'hardware' ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white font-semibold' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white'"
                            class="flex min-h-10 grow items-center justify-center gap-1.5 rounded-md px-2 py-1 text-theme-xs font-medium transition-colors sm:grow-0">
                            <i data-lucide="hard-drive" class="w-3.5 h-3.5"></i>
                            Hardware Categories
                            <span class="rounded-full bg-brand-50 px-2 py-0.5 text-theme-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">{{ $categories->count() }}</span>
                        </button>
                        <button type="button" :aria-pressed="catalogTab === 'consumable'" @click="catalogTab = 'consumable'"
                            :class="catalogTab === 'consumable' ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white font-semibold' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white'"
                            class="flex min-h-10 grow items-center justify-center gap-1.5 rounded-md px-2 py-1 text-theme-xs font-medium transition-colors sm:grow-0">
                            <i data-lucide="package" class="w-3.5 h-3.5"></i>
                            Consumables
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-theme-xs font-semibold text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">{{ $consumables->count() }}</span>
                        </button>
                        <button type="button" :aria-pressed="catalogTab === 'license'" @click="catalogTab = 'license'"
                            :class="catalogTab === 'license' ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white font-semibold' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white'"
                            class="flex min-h-10 grow items-center justify-center gap-1.5 rounded-md px-2 py-1 text-theme-xs font-medium transition-colors sm:grow-0">
                            <i data-lucide="key" class="w-3.5 h-3.5"></i>
                            Licenses
                            <span class="rounded-full bg-green-50 px-2 py-0.5 text-theme-xs font-semibold text-green-600 dark:bg-green-500/15 dark:text-green-400">{{ $licenses->count() }}</span>
                        </button>
                    </div>
                </div>

                {{-- Hardware Categories Table --}}
                <div x-show="catalogTab === 'hardware'" class="max-w-full overflow-x-auto">
                    <table class="asset-grid ui-table ui-directory">
                        <thead>
                            <tr>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Category Name</th>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Type</th>
                                <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Request Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($categories as $cat)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                                    <td class="asset-identity font-medium text-gray-900 dark:text-white/90 dark:text-white">
                                        {{ $cat->name }}
                                    </td>
                                    <td class="text-gray-500 dark:text-gray-400" data-label="Type">
                                        IT Hardware Category
                                    </td>
                                    <td class="asset-wide ui-directory-actions text-end">
                                        <form action="{{ route('asset-requests.store') }}" method="POST" class="inline-flex items-center gap-1.5 justify-end">
                                            @csrf
                                            <input type="hidden" name="requestable_type" value="category">
                                            <input type="hidden" name="requestable_id" value="{{ $cat->id }}">
                                            <input type="number" name="qty" min="1" max="50" value="1" aria-label="Quantity for {{ $cat->name }}"
                                                class="h-8 w-14 rounded-lg border border-gray-200 bg-gray-50 px-2 text-center text-xs font-semibold text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white"
                                                title="Quantity">
                                            <button type="submit" class="asset-primary">
                                                <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i> Request
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <x-empty-state columns="3" :filterable="false" title="No hardware categories"
                                    description="Requestable hardware categories will appear here." />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Consumables Table --}}
                <div x-show="catalogTab === 'consumable'" class="max-w-full overflow-x-auto" style="display: none;">
                    <table class="asset-grid ui-table ui-directory">
                        <thead>
                            <tr>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Product</th>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Category / Brand</th>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Stock Status</th>
                                <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Request Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($consumables as $con)
                                @php
                                    $conOut = $con->quantity <= 0;
                                    $conLow = !$conOut && $con->quantity <= ($con->low_threshold ?? 5);
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                                    <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                        <div class="flex flex-col">
                                            <span class="font-medium text-gray-900 dark:text-white">{{ $con->product?->name ?? 'Consumable' }}</span>
                                            <span class="ui-meta">Model: {{ $con->product?->product_type ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td data-label="Category / Brand">
                                        <div class="flex flex-col">
                                            <span class="text-gray-800 dark:text-gray-200">{{ $con->product?->category?->name ?? '-' }}</span>
                                            <span class="ui-meta">{{ $con->product?->brand?->name ?? '' }}</span>
                                        </div>
                                    </td>
                                    <td data-label="Stock Status">
                                        @if($conOut)
                                            <x-ui.badge color="danger" variant="light" size="sm" featherIcon="x-circle">Out of Stock</x-ui.badge>
                                        @elseif($conLow)
                                            <x-ui.badge color="warning" variant="light" size="sm" featherIcon="alert-circle">Low: {{ $con->quantity }} left</x-ui.badge>
                                        @else
                                            <x-ui.badge color="success" variant="light" size="sm" featherIcon="circle-check">{{ $con->quantity }} available</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="asset-wide ui-directory-actions text-end">
                                        @if($conOut)
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-400 dark:bg-gray-800 dark:text-gray-500">
                                                <i data-lucide="circle-x" class="w-3.5 h-3.5"></i> Unavailable
                                            </span>
                                        @else
                                            <form action="{{ route('asset-requests.store') }}" method="POST" class="inline-flex items-center gap-1.5 justify-end">
                                                @csrf
                                                <input type="hidden" name="requestable_type" value="consumable">
                                                <input type="hidden" name="requestable_id" value="{{ $con->id }}">
                                                <input type="number" name="qty" min="1" max="{{ min(50, $con->quantity) }}" value="1" aria-label="Quantity for {{ $con->product?->name ?? 'consumable' }}"
                                                    class="h-8 w-14 rounded-lg border border-gray-200 bg-gray-50 px-2 text-center text-xs font-semibold text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white"
                                                    title="Quantity">
                                                <button type="submit" class="asset-primary">
                                                    <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i> Request
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <x-empty-state columns="4" :filterable="false" title="No consumables available"
                                    description="Available supplies will appear here." />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Licenses Table --}}
                <div x-show="catalogTab === 'license'" class="max-w-full overflow-x-auto" style="display: none;">
                    <table class="asset-grid ui-table ui-directory">
                        <thead>
                            <tr>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">License Name</th>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Manufacturer</th>
                                <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Seats</th>
                                <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Request Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($licenses as $lic)
                                @php
                                    $licAvail = max(0, $lic->seats - $lic->active_seats_count);
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                                    <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                        <div class="flex flex-col">
                                            <span class="font-medium text-gray-900 dark:text-white">{{ $lic->name }}</span>
                                            <span class="font-mono text-theme-xs text-brand-600 dark:text-brand-400">{{ $lic->license_tag }}</span>
                                        </div>
                                    </td>
                                    <td class="text-gray-600 dark:text-gray-400" data-label="Manufacturer">
                                        {{ $lic->manufacturer ?? '-' }}
                                    </td>
                                    <td data-label="Seats">
                                        @if($licAvail <= 0)
                                            <x-ui.badge color="danger" variant="light" size="sm">All Seats Used</x-ui.badge>
                                        @else
                                            <x-ui.badge color="success" variant="light" size="sm">{{ $licAvail }} of {{ $lic->seats }} seats</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="asset-wide ui-directory-actions text-end">
                                        @if($licAvail <= 0)
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-400 dark:bg-gray-800 dark:text-gray-500">
                                                <i data-lucide="circle-x" class="w-3.5 h-3.5"></i> Unavailable
                                            </span>
                                        @else
                                            <form action="{{ route('asset-requests.store') }}" method="POST" class="inline-flex items-center gap-1.5 justify-end">
                                                @csrf
                                                <input type="hidden" name="requestable_type" value="license">
                                                <input type="hidden" name="requestable_id" value="{{ $lic->id }}">
                                                <input type="number" name="qty" min="1" max="{{ min(50, $licAvail) }}" value="1" aria-label="Quantity for {{ $lic->name }}"
                                                    class="h-8 w-14 rounded-lg border border-gray-200 bg-gray-50 px-2 text-center text-xs font-semibold text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white"
                                                    title="Quantity">
                                                <button type="submit" class="asset-primary">
                                                    <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i> Request
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <x-empty-state columns="4" :filterable="false" title="No licenses available"
                                    description="Available software licenses will appear here." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- My Recent Requests Sidebar --}}
        <div class="lg:col-span-1">
            <div class="asset-surface">
                <div class="border-b border-gray-100 p-3.5 dark:border-gray-800 sm:p-4">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <i data-lucide="clock" class="w-4 h-4 text-brand-500"></i>
                        My Recent Requests
                    </h3>
                </div>
                <div class="p-3.5 sm:p-4 space-y-2.5">
                    @forelse($myRequests as $req)
                        @php
                            $reqColor = $req->status_badge_color;
                            $reqIcon = $req->status_badge_icon;
                            $typeColor = $req->requestable_type_label === 'Hardware' ? 'primary' : 'info';
                        @endphp
                        <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-950 hover:bg-gray-50 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-xs font-semibold text-gray-900 dark:text-white" title="{{ $req->requestable_name }}">{{ $req->requestable_name }}</span>
                                <x-ui.badge :color="$reqColor" variant="light" size="sm" :featherIcon="$reqIcon">{{ ucfirst($req->status) }}</x-ui.badge>
                            </div>
                            <div class="mt-1.5 flex items-center gap-2">
                                <x-ui.badge :color="$typeColor" variant="light" size="sm">{{ $req->requestable_type_label }}</x-ui.badge>
                                <span class="text-xs text-gray-500 dark:text-gray-400">Qty: {{ $req->qty ?? 1 }}</span>
                                <span class="ml-auto text-theme-xs text-gray-400">{{ $req->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    @empty
                        <x-empty-state variant="activity" :filterable="false" title="No requests submitted yet"
                            description="Request an item from the catalog to track it here." />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
