@extends('layouts.app', ['title' => 'Consumable Transactions'])

@section('content')
    @php
        $sorts = ['transaction_date' => 'Date', 'quantity_after' => 'Ending Stock', 'total_cost' => 'Total Cost'];
    @endphp
    <div class="space-y-4">
        <x-assets.page-header heading="Consumable Transactions"
            description="Review restocks, checkouts and the balance after each transaction."
            :items="[['label' => 'Consumables', 'url' => route('consumables.index')]]" />
        @include('pages.consumables._sections')

        <div class="asset-surface">
            @include('pages.consumables._toolbar', ['history' => true])
            @include('pages.consumables._ledger', ['compact' => false])
            <x-common.table-pagination :paginator="$transactions" />
        </div>
    </div>
@endsection
