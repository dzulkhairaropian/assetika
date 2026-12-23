@extends('layouts.app', ['title' => 'Create License'])

@section('content')

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Create License" :items="[['label' => 'Licenses', 'url' => route('licenses.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="ui-muted">
                    Register software, seat capacity and subscription terms.
            </p>
            <a href="{{ route('licenses.index') }}"
               class="asset-action">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Back to Licenses
            </a>
        </div>

        @if(session('success')) <x-ui.alert variant="success" message="{{ session('success') }}" /> @endif

        @if($errors->any())
            <x-ui.alert variant="error" :message="$errors->first()" />
        @endif

        @include('pages.licenses._form', ['editing' => false, 'license' => new \App\Models\License])
    </div>
@endsection
