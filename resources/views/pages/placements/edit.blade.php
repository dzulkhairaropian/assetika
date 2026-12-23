@extends('layouts.app', ['title' => 'Edit Placement'])

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="Edit Placement" :items="[['label' => 'Customer Placements', 'url' => route('placements.index')], ['label' => $placement->handover_snapshot['tag'], 'url' => route('placements.show', $placement)]]" />
    <p class="-mt-3 text-xs text-gray-600 dark:text-gray-400">Update the site, contacts and schedule for this asset. To switch assets, use Return or Replace.</p>
    @include('pages.placements.feedback')
    @include('pages.placements.form')
</div>
@endsection
