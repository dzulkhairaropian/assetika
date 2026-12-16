@extends('layouts.app')

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Consumable Transactions" :items="[['label' => 'Consumables', 'url' => route('consumables.index')]]" />
        <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">Review restocks, checkouts and the balance after each transaction.</p>
        @include('pages.consumables._sections')
        @include('pages.consumables._feedback')
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            @include('pages.consumables._toolbar', ['history' => true])
            @include('pages.consumables._ledger', ['compact' => false])
            <x-common.table-pagination :paginator="$transactions" />
        </div>
    </div>
@endsection
