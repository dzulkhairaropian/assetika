@extends('layouts.app', ['title' => 'Edit License'])

@section('content')

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit License" :items="[['label' => 'Licenses', 'url' => route('licenses.index')], ['label' => $license->license_tag, 'url' => route('licenses.show', $license)]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Update software or appliance license details for <strong class="text-gray-900 dark:text-white">{{ $license->license_tag }}</strong>.
            </p>
            <a href="{{ route('licenses.show', $license) }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                View Details & Seats
            </a>
        </div>

        @if(session('success')) <x-ui.alert variant="success" message="{{ session('success') }}" /> @endif

        @if($errors->any())
            <x-ui.alert variant="error" :message="$errors->first()" />
        @endif

        @include('pages.licenses._form', ['editing' => true])
    </div>
@endsection
