@extends('layouts.app', ['title' => 'Place at Customer'])

@section('content')
@php
    $picker = route('placements.create', request()->only(['search','category_id','company_id','page','per_page']));
@endphp
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="Place at Customer" :items="[['label' => 'Customer Placements', 'url' => route('placements.index')], ['label' => 'Select Asset', 'url' => $picker]]" />
    <p class="-mt-3 text-xs text-gray-600 dark:text-gray-400">Record who will receive this asset, where it will be used and when it should return.</p>
    @include('pages.placements.feedback')
    @include('pages.placements.form')
</div>
@endsection
