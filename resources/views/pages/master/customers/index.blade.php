@extends('layouts.app', ['title' => 'Customers & Sites'])

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="Customers &amp; Sites" :items="[['label' => 'Customer Placements', 'url' => route('placements.index')], ['label' => 'Customers & Sites']]" />
    @include('pages.placements.feedback')
    @if($asset)
        <a class="placement-link" href="{{ route('placements.create', ['asset_id' => $asset->id]) }}">&larr; Back to placement for {{ $asset->asset_tag }}</a>
    @endif
    <details class="placement-panel" @if($customers->isEmpty() || $errors->any()) open @endif>
        <summary class="placement-link">+ Add customer and first site</summary>
        <form method="POST" action="{{ route('customers.store') }}" class="grid gap-3 md:grid-cols-2">
            @csrf
            <label class="placement-field">Operating company
                <select class="placement-input" name="company_id" required>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id') == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="placement-field">Customer name
                <input class="placement-input" name="name" maxlength="150" value="{{ old('name') }}" required>
            </label>
            @include('pages.master.customers.site-fields', ['record' => null])
            <div><button class="placement-primary">Save Customer &amp; Site</button></div>
        </form>
    </details>
    <form class="flex items-center gap-2" method="GET">
        @if($asset)<input type="hidden" name="asset_id" value="{{ $asset->id }}">@endif
        <input class="placement-input max-w-sm" name="search" aria-label="Search customers or sites" placeholder="Search customers or sites" type="search" value="{{ request('search') }}">
        <button class="placement-action">Search</button>
    </form>
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        @forelse($customers as $customer)
            <section class="space-y-2 border-b border-gray-100 p-4 text-xs text-gray-700 dark:border-gray-800 dark:text-gray-300">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-gray-900 dark:text-white">{{ $customer->name }} &middot; {{ $customer->company->code }}</h2>
                    <details>
                        <summary class="placement-link">Rename customer</summary>
                        <form method="POST" action="{{ route('customers.update', $customer) }}" class="mt-2 flex gap-2">
                            @csrf @method('PATCH')
                            <input class="placement-input" name="name" aria-label="Customer name" maxlength="150" required value="{{ $customer->name }}">
                            <button class="placement-action">Save</button>
                        </form>
                    </details>
                </div>
                @foreach($customer->sites as $site)
                    <div class="grid gap-2 rounded-lg bg-gray-50 p-3 sm:grid-cols-[1fr_2fr_auto_auto] dark:bg-gray-950">
                        <strong>{{ $site->name }}</strong>
                        <span>{{ $site->address }}</span>
                        <a class="placement-link" href="{{ route('placements.index', ['site_id' => $site->id]) }}">{{ $site->active_count }} active</a>
                        @if($asset)
                            <a class="placement-link" href="{{ route('placements.create', ['asset_id' => $asset->id, 'site_id' => $site->id]) }}">Select site</a>
                        @endif
                        <details class="sm:col-span-full">
                            <summary class="placement-link">Edit site</summary>
                            <form class="mt-2 grid items-end gap-2 md:grid-cols-[1fr_2fr_auto]" method="POST" action="{{ route('customers.sites.update', [$customer, $site]) }}">
                                @csrf @method('PATCH')
                                @include('pages.master.customers.site-fields', ['record' => $site])
                                <button class="placement-action">Update Site</button>
                            </form>
                        </details>
                    </div>
                @endforeach
                <details>
                    <summary class="placement-link">+ Add site</summary>
                    <form class="mt-2 grid items-end gap-2 md:grid-cols-[1fr_2fr_auto]" method="POST" action="{{ route('customers.sites.store', $customer) }}">
                        @csrf
                        @include('pages.master.customers.site-fields', ['record' => null])
                        <button class="placement-action">Save Site</button>
                    </form>
                </details>
            </section>
        @empty
            <p class="p-4 text-sm text-gray-500 dark:text-gray-400">No matching customers. Add a customer and its first site to get started.</p>
        @endforelse
        <x-common.table-pagination :paginator="$customers" :sizes="[10,25,50,100]" />
    </div>
</div>
@endsection
