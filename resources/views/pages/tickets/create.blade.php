@extends('layouts.app', ['title' => 'Create New Ticket'])

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="Create New Ticket" :items="[['label' => 'Tickets', 'url' => route('tickets.index')]]" />

    <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <p class="ui-muted">
                Submit an IT support incident, hardware fault, or service request.
        </p>
        <a href="{{ route('tickets.index') }}"
           class="asset-action">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            Back to Tickets
        </a>
    </div>

    @if(session('success'))
        <x-ui.alert variant="success" message="{{ session('success') }}" />
    @endif
    @if(session('error'))
        <x-ui.alert variant="error" message="{{ session('error') }}" />
    @endif

    <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data" class="asset-form">
        @csrf
        @include('pages.tickets._form')
    </form>
</div>
@endsection
