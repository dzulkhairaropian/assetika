@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="Place at Customer" :items="[['label' => 'Customer Placements', 'url' => route('placements.index')], ['label' => 'New Placement']]" />
    @include('pages.placements.feedback')
    <form class="placement-panel max-w-4xl" method="POST" action="{{ route('placements.store') }}" x-data="{ purpose: @js(old('purpose', 'instrument')) }">
        @csrf
        <input type="hidden" name="asset_id" value="{{ $asset->id }}">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold">{{ $asset->asset_tag }} &middot; {{ $asset->device_name }}</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $company->name }} / {{ $asset->department->name }}</p>
            </div>
            <a class="placement-link" href="{{ route('placements.create') }}">Change asset</a>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
            <h3 class="font-semibold">Customer &amp; contacts</h3>
            <a class="placement-link" href="{{ route('customers.index', ['asset_id' => $asset->id]) }}">+ Add customer or site</a>
        </div>
        @if($sites->isEmpty())
            <p>Add a customer and its first site for {{ $company->name }} to continue.</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.searchable-select name="customer_site_id" label="Customer / Site" :required="true" :options="$sites->all()" :selected="old('customer_site_id', request('site_id'))" placeholder="Select customer site" />
                <x-form.searchable-select name="internal_pic_id" label="Internal PIC" :required="true" :options="$people->toArray()" :selected="old('internal_pic_id')" placeholder="Select responsible employee" />
                <label class="placement-field">Customer PIC *
                    <input class="placement-input" name="customer_pic" value="{{ old('customer_pic') }}" maxlength="100" required>
                </label>
                <label class="placement-field">Customer phone or email *
                    <input class="placement-input" name="contact" value="{{ old('contact') }}" maxlength="100" required>
                </label>
                <label class="placement-field">Purpose *
                    <select name="purpose" class="placement-input" x-model="purpose" required>
                        @foreach(App\Models\AssetPlacement::PURPOSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('purpose') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="placement-field">Related instrument <span class="sr-only">Required for instrument support</span>
                    <input class="placement-input" name="instrument" value="{{ old('instrument') }}" maxlength="255" :required="purpose === 'instrument'" placeholder="Instrument model or serial number">
                </label>
                <label class="placement-field">Placement date *
                    <input class="placement-input" name="placed_at" type="date" value="{{ old('placed_at', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                </label>
                <label class="placement-field">Expected return
                    <input class="placement-input" name="expected_return_date" type="date" value="{{ old('expected_return_date') }}" :required="purpose === 'temporary'">
                    <span class="text-gray-500 dark:text-gray-400">Required for temporary loans.</span>
                </label>
                <label class="placement-field sm:col-span-2">Condition, accessories and notes
                    <textarea class="placement-input" rows="2" name="notes" maxlength="500">{{ old('notes') }}</textarea>
                </label>
            </div>
            <p class="text-xs">The unit will leave available stock. Download the numbered handover on the next page for both parties to sign.</p>
            <button class="placement-primary">Place &amp; Create Handover</button>
        @endif
        <a class="placement-action" href="{{ route('assets.index') }}">Cancel</a>
    </form>
</div>
@endsection
