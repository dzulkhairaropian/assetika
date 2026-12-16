@extends('layouts.app')

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Create Kit" :items="[['label' => 'Asset Kits', 'url' => route('kits.index')]]" />
        <div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-gray-500 dark:text-gray-400">Select inventory items and quantities for a new kit.</p>
            <a href="{{ route('kits.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="arrow-left" class="size-3.5"></i>Back to Asset Kits</a>
        </div>
        @include('pages.kits._feedback')
        @include('pages.kits._form', ['editing' => false])
    </div>
@endsection
