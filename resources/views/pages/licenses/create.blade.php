@extends('layouts.app')

@section('content')

    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Create License" :items="[['label' => 'Licenses', 'url' => route('licenses.index')]]" />

        <div class="-mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-gray-500 dark:text-gray-400">
                    Register software, seat capacity and subscription terms.
            </p>
            <a href="{{ route('licenses.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 transition">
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
