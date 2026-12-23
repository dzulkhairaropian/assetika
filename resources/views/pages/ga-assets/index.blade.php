@extends('layouts.app', ['title' => 'General Affairs Asset Management'])

@section('content')
    <div class="space-y-4" x-data="{
        selectedItems: [],
        selectAll: false,
        toggleAll() {
            this.selectAll = !this.selectAll;
            if (this.selectAll) {
                this.selectedItems = Array.from(document.querySelectorAll('.row-checkbox')).map(el => ({ id: Number(el.value) }));
            } else {
                this.selectedItems = [];
            }
        },
        toggleItem(asset) {
            const index = this.selectedItems.findIndex(a => a.id === asset.id);
            if (index > -1) {
                this.selectedItems.splice(index, 1);
            } else {
                this.selectedItems.push(asset);
            }
            this.selectAll = this.selectedItems.length === document.querySelectorAll('.row-checkbox').length;
        }
    }">
        <x-common.page-breadcrumb pageTitle="General Affairs Asset Management" />

        <p class="-mt-3 ui-muted">
            Manage General Affairs physical assets (vehicles, office furniture, appliances, and fixtures).
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        {{-- Actionable vehicle tax and warranty alerts --}}
        @if(($taxDueVehiclesCount ?? 0) > 0 || ($warrantyExpiringCount ?? 0) > 0)
            <div class="flex flex-wrap gap-2" aria-label="GA asset alerts">
                @if(($taxDueVehiclesCount ?? 0) > 0)
                    <a href="{{ route('ga-assets.index', ['filter' => 'tax_due']) }}" class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900 transition-colors hover:bg-amber-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 dark:border-amber-900/40 dark:bg-amber-500/10 dark:text-amber-300">
                        <i data-lucide="truck" aria-hidden="true" class="h-4 w-4"></i>
                        <span><strong>{{ $taxDueVehiclesCount }}</strong> vehicle taxes due or overdue</span>
                        <i data-lucide="arrow-right" aria-hidden="true" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
                @if(($warrantyExpiringCount ?? 0) > 0)
                    <a href="{{ route('ga-assets.index', ['filter' => 'warranty_expiring']) }}" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-medium text-blue-900 transition-colors hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:border-blue-900/40 dark:bg-blue-500/10 dark:text-blue-300">
                        <i data-lucide="shield-alert" aria-hidden="true" class="h-4 w-4"></i>
                        <span><strong>{{ $warrantyExpiringCount }}</strong> warranties expiring within 30 days</span>
                        <i data-lucide="arrow-right" aria-hidden="true" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            </div>
        @endif

        {{-- Bulk Delete Form --}}
        <form id="bulkDeleteForm" action="{{ route('ga-assets.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <template x-for="asset in selectedItems" :key="asset.id">
                <input type="hidden" name="ids[]" :value="asset.id">
            </template>
        </form>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedItems.length > 0"
            x-transition
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 p-3 shadow-xs dark:border-brand-900/50 dark:bg-brand-950/40"
            style="display: none;">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
                <span class="text-xs font-semibold text-brand-700 dark:text-brand-400">
                    <span x-text="selectedItems.length"></span> assets selected.
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="if (confirm('Are you sure you want to delete the selected assets?')) { document.getElementById('bulkDeleteForm').submit(); }"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-rose-700 transition">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Delete Selected
                </button>
            </div>
        </div>

        {{-- Main Table Container (Exact Asset Index Layout) --}}
        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search code, asset name, plate"
                :filter-keys="['category_id', 'status', 'filter']" :selectable="$assets->isNotEmpty()" :sorts="['asset_code' => 'Asset Code', 'name' => 'Name & Model', 'category' => 'Category', 'status' => 'Status', 'purchase_price' => 'Acquisition Cost']">
                <x-slot:actions>
                    <a href="{{ route('ga-assets.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add GA Asset</a>
                </x-slot:actions>
                <x-slot:summary><span class="ui-meta tabular-nums max-sm:hidden">{{ number_format($assets->total()) }} {{ Str::plural('record', $assets->total()) }}</span></x-slot:summary>
                <x-form.searchable-select name="category_id" label="Category" :options="$categories->map(fn($c) => ['id' => $c->id, 'text' => $c->name])->toArray()" :selected="request('category_id')" placeholder="All Categories" input-class="asset-input" />
                <label class="asset-field">Status
                    <select name="status" class="asset-input">
                        <option value="">All Statuses</option>
                        @foreach(['Available', 'Deployed', 'In Repair', 'Disposed'] as $status)
                            <option value="{{ $status }}" {{ request('status') == $status ? 'selected' : '' }}>{{ $status }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="asset-field">Due dates
                    <select name="filter" class="asset-input">
                        <option value="">All due dates</option>
                        <option value="tax_due" @selected(request('filter') === 'tax_due')>Tax due</option>
                        <option value="warranty_expiring" @selected(request('filter') === 'warranty_expiring')>Warranty expiring</option>
                    </select>
                </label>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($assets->isEmpty())></th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="asset_code" label="Asset Code" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="name" label="Name & Model" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="category" label="Category" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="status" label="Status" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="purchase_price" label="Acquisition Cost" />
                            </th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($assets as $asset)
                            @php
                                $statusSlug = strtolower($asset->status);
                                if ($statusSlug === 'available') {
                                    $color = 'success';
                                } elseif ($statusSlug === 'deployed') {
                                    $color = 'primary';
                                } elseif (in_array($statusSlug, ['in repair', 'maintenance'])) {
                                    $color = 'warning';
                                } else {
                                    $color = 'secondary';
                                }
                                $taxDue = $asset->vehicle?->tax_due_date && $asset->vehicle->tax_due_date <= today()->addDays(30);
                                $warrantyExpiring = $asset->warranty_expiry_date && $asset->warranty_expiry_date->between(today(), today()->addDays(30));
                            @endphp
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition-colors duration-150" :aria-selected="selectedItems.some(a => a.id === {{ $asset->id }})">
                                <td class="asset-pick text-center"><input type="checkbox" value="{{ $asset->id }}" aria-label="Select GA asset {{ $asset->asset_code }}" :checked="selectedItems.some(a => a.id === {{ $asset->id }})" @click="toggleItem({ id: {{ $asset->id }} })" class="row-checkbox asset-select"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                    <a href="{{ route('ga-assets.show', $asset) }}" class="font-bold font-mono text-brand-600 hover:text-brand-700 hover:underline dark:text-brand-400">
                                        {{ $asset->asset_code }}
                                    </a>
                                </td>
                                <td data-label="Name & Model">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ $asset->name }}</span>
                                        <span class="text-theme-xs text-gray-500 dark:text-gray-400">{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: ($asset->vehicle?->license_plate ?? 'GA asset') }} · Qty {{ $asset->qty }}</span>
                                    </div>
                                </td>
                                <td data-label="Category">
                                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-theme-xs font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                        {{ optional($asset->category)->name ?? 'General' }}
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <x-ui.badge :color="$color" variant="light" size="sm">{{ $asset->status }}</x-ui.badge>
                                    @if($taxDue)
                                        <span class="mt-1 block text-theme-xs font-medium text-amber-700 dark:text-amber-400">Tax due {{ $asset->vehicle->tax_due_date->format('d M Y') }}</span>
                                    @elseif($warrantyExpiring)
                                        <span class="mt-1 block text-theme-xs font-medium text-blue-700 dark:text-blue-400">Warranty due {{ $asset->warranty_expiry_date->format('d M Y') }}</span>
                                    @endif
                                </td>
                                <td class="font-mono text-gray-700 dark:text-gray-300" data-label="Acquisition Cost">
                                    {{ $asset->purchase_price !== null ? 'Rp '.number_format($asset->purchase_price, 0, ',', '.') : '—' }}
                                </td>
                                <td class="asset-wide ui-directory-actions text-end">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('ga-assets.show', $asset) }}"
                                           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-gray-200 bg-white text-gray-500 shadow-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition"
                                           title="View Details" aria-label="View {{ $asset->asset_code }}">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        </a>
                                        <a href="{{ route('ga-assets.edit', $asset) }}"
                                           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-gray-200 bg-white text-gray-500 shadow-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition"
                                           title="Edit Asset" aria-label="Edit {{ $asset->asset_code }}">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" title="No GA assets yet"
                                description="Add equipment, vehicles or facilities to your inventory."
                                action-label="Add GA Asset" :action-href="route('ga-assets.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$assets" :sizes="[10, 25, 50, 100]" />
        </div>
    </div>
@endsection
