@extends('layouts.app', ['title' => 'Customers & Sites'])

@section('content')
@php
    $context = request()->only('asset_id', 'per_page');
    $filtered = request()->anyFilled(['search', 'company_id']) || $customers->currentPage() > 1;
    $menuItem = 'flex min-h-11! w-full items-center gap-2 rounded-lg px-3 py-2 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-500 dark:text-gray-200 dark:hover:bg-gray-800';
@endphp
<div class="space-y-4">
    <x-assets.page-header heading="Customers & Sites"
        :items="[['label' => 'Customer Placements', 'url' => route('placements.index')]]"
        :description="$asset ? 'Select a site for '.$asset->asset_tag.' or add a new location.' : 'Find customers by name, site or address and track active placements.'">
        @if($asset)
            <a class="asset-link inline-flex min-h-11 items-center gap-2" href="{{ route('placements.create', ['asset_id' => $asset->id]) }}">
                <i data-lucide="arrow-left" class="size-4" aria-hidden="true"></i>Back to Placement
            </a>
        @endif
    </x-assets.page-header>

    <section class="asset-surface" aria-label="Customer directory">
        <x-assets.list-toolbar placeholder="Name or address" parameter="asset_id" :current="$asset?->id"
            :filter-keys="$companies->count() > 1 ? ['company_id'] : []">
            <div>
                <x-ui.input type="select" name="company_id" label="Operating company">
                    <option value="">All companies</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </x-ui.input>
            </div>
            <x-slot:actions>
                <button type="button" class="asset-primary" aria-haspopup="dialog" data-editor="create"
                        data-url="{{ route('customers.store') }}" @click="$dispatch('customer-editor', $el.dataset)">
                    <i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Customer
                </button>
            </x-slot:actions>
        </x-assets.list-toolbar>

        <table class="asset-grid ui-table ui-directory">
            <caption class="sr-only">Customers, operating companies, sites and active placements</caption>
            <thead>
                <tr>
                    <th scope="col" class="w-[38%]">Customer / Operating company</th>
                    <th scope="col" class="lg:pl-4">Site &amp; address</th>
                    <th scope="col" class="w-36">Placements</th>
                    @if($asset)<th scope="col" class="w-32"><span class="sr-only">Select a site</span></th>@endif
                    <th scope="col" class="w-20 text-right">Actions</th>
                </tr>
            </thead>
            @forelse($customers as $customer)
                <tbody class="[&+tbody]:border-t [&+tbody]:border-solid [&+tbody]:border-gray-200 lg:hover:bg-gray-50 dark:[&+tbody]:border-gray-700 dark:lg:hover:bg-gray-800">
                    @foreach($customer->sites->isEmpty() ? [null] : $customer->sites as $site)
                        <tr>
                            @if($loop->first)
                                <td rowspan="{{ max(1, $customer->sites->count()) }}" class="asset-identity wrap-anywhere">
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                            <i data-lucide="building-2" class="size-5" aria-hidden="true"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-800 dark:text-white/90">{{ $customer->name }}</div>
                                            <div class="ui-meta mt-1 flex items-center gap-1.5">
                                                <span class="shrink-0 rounded bg-gray-100 px-1.5 py-0.5 font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $customer->company->code }}</span>
                                                {{ $customer->company->name }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            @endif
                            <td data-label="Site &amp; address" @class(['asset-wide wrap-anywhere lg:pl-4', 'max-lg:pr-12' => !$loop->first])>
                                @if($site)
                                    <div class="flex items-start gap-2">
                                        <i data-lucide="map-pin" class="mt-0.5 size-4 shrink-0 text-gray-500 dark:text-gray-400" aria-hidden="true"></i>
                                        <div>
                                            <div class="font-medium text-gray-800 dark:text-white/90">{{ $site->name }}</div>
                                            @if($site->address !== $site->name)
                                                <div class="ui-meta mt-1 whitespace-pre-line">{{ $site->address }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="ui-muted">No sites yet</span>
                                @endif
                            </td>
                            <td data-label="Placements">
                                @if($site)
                                    <a class="inline-flex min-h-11 items-center gap-1 rounded-lg text-gray-500 hover:text-brand-600 focus-visible:outline-brand-500 dark:text-gray-400 dark:hover:text-brand-300"
                                       href="{{ route('placements.index', ['site_id' => $site->id, 'tab' => 'active']) }}"
                                       aria-label="{{ $site->active_count }} active placements at {{ $site->name }}">
                                        <x-ui.badge :color="$site->active_count ? 'success' : 'secondary'">{{ $site->active_count }} active</x-ui.badge>
                                        <i data-lucide="chevron-right" class="size-4" aria-hidden="true"></i>
                                    </a>
                                @else
                                    &mdash;
                                @endif
                            </td>
                            @if($asset)
                                <td class="self-end">
                                    @if($site)
                                        <a class="asset-action" href="{{ route('placements.create', ['asset_id' => $asset->id, 'site_id' => $site->id]) }}">Select Site</a>
                                    @endif
                                </td>
                            @endif
                            <td class="asset-row-menu text-right [&_button[aria-expanded]]:size-11">
                                <x-assets.row-actions :tag="$customer->name.($site ? ' / '.$site->name : '')">
                                    @if($site)
                                        <a class="{{ $menuItem }}" href="{{ route('placements.index', ['site_id' => $site->id]) }}">
                                            <i data-lucide="history" class="size-4" aria-hidden="true"></i>All Placements
                                        </a>
                                        <button type="button" class="{{ $menuItem }}" aria-haspopup="dialog"
                                                data-editor="edit-{{ $site->id }}" data-url="{{ route('customers.sites.update', [$customer, $site]) }}"
                                                data-customer="{{ $customer->name }}" data-site="{{ $site->name }}" data-address="{{ $site->address }}"
                                                @click="$refs.trigger.focus(); $dispatch('customer-editor', $el.dataset)">
                                            <i data-lucide="map-pin-pen" class="size-4" aria-hidden="true"></i>Edit Site
                                        </button>
                                        <hr class="my-1 border-gray-100 dark:border-gray-800">
                                    @endif
                                    <button type="button" class="{{ $menuItem }}" aria-haspopup="dialog"
                                            data-editor="add-{{ $customer->id }}" data-url="{{ route('customers.sites.store', $customer) }}"
                                            data-customer="{{ $customer->name }}" @click="$refs.trigger.focus(); $dispatch('customer-editor', $el.dataset)">
                                        <i data-lucide="map-pin-plus" class="size-4" aria-hidden="true"></i>Add Site
                                    </button>
                                    <button type="button" class="{{ $menuItem }}" aria-haspopup="dialog"
                                            data-editor="rename-{{ $customer->id }}" data-url="{{ route('customers.update', $customer) }}"
                                            data-customer="{{ $customer->name }}" @click="$refs.trigger.focus(); $dispatch('customer-editor', $el.dataset)">
                                        <i data-lucide="pencil" class="size-4" aria-hidden="true"></i>Rename Customer
                                    </button>
                                </x-assets.row-actions>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody>
                    <x-empty-state :columns="$asset ? 5 : 4" :filterable="false" :variant="$filtered ? 'search' : 'people'"
                        :title="$filtered ? 'No matching customers' : 'No customers yet'"
                        :description="$filtered ? 'Try a different customer, site or address.' : 'Add a customer and its first site to start placing assets.'">
                        @if($filtered)
                            <a href="{{ route('customers.index', $context) }}" class="empty-secondary">Clear Filters</a>
                        @else
                            <button type="button" class="empty-primary" aria-haspopup="dialog" data-editor="create"
                                    data-url="{{ route('customers.store') }}" @click="$dispatch('customer-editor', $el.dataset)">
                                <i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Customer
                            </button>
                        @endif
                    </x-empty-state>
                </tbody>
            @endforelse
        </table>
        <x-common.table-pagination :paginator="$customers" :sizes="[10, 25, 50, 100]" />
    </section>
    @include('pages.master.customers.editor')
</div>
@endsection
