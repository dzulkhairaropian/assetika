@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="New Placement" :items="[['label' => 'Customer Placements', 'url' => route('placements.index')], ['label' => 'New Placement']]" />
    <form class="placement-panel max-w-xl" method="GET" action="{{ route('placements.create') }}">
        <h2 class="font-semibold">Choose an available IT asset</h2>
        @if($assets->isEmpty())
            <p>No units are currently available for placement.</p>
        @else
            <x-form.searchable-select name="asset_id" label="Asset" :required="true" :options="$assets->all()" placeholder="Search by asset tag or device name" />
            <button class="placement-primary">Continue</button>
        @endif
        <a class="placement-action" href="{{ route('assets.index') }}">Inventory</a>
    </form>
</div>
@endsection
