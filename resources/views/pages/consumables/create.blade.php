@extends('layouts.app', ['title' => 'Create Consumable'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Create Consumable" :items="[['label' => 'Consumables', 'url' => route('consumables.index')]]" />
        <div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="ui-muted">Choose a catalog product and set its opening stock.</p>
            <a href="{{ route('consumables.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="arrow-left" class="size-3.5"></i>Back to Inventory</a>
        </div>
        @include('pages.consumables._feedback')
        @include('pages.consumables._form', ['editing' => false])
    </div>
@endsection
