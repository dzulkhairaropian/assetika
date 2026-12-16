@extends('layouts.app')

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Component" :items="[['label' => 'Components', 'url' => route('components.index')]]" />
        <div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-gray-500 dark:text-gray-400">Update <strong class="font-mono text-gray-800 dark:text-white">{{ $component->component_tag ?: $component->name }}</strong> and its purchase details.</p>
            <a href="{{ route('components.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="arrow-left" class="size-3.5"></i>Back to Components</a>
        </div>
        @include('pages.components._feedback')
        @include('pages.components._form', ['editing' => true])
    </div>
@endsection
