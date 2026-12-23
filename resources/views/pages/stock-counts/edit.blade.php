@extends('layouts.app', ['title' => 'Edit Audit'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Edit Audit" :items="[['label' => 'Stock Audit', 'url' => route('stock-counts.index')], ['label' => $stockCount->name, 'url' => route('stock-counts.show', $stockCount)]]" />
        <div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-gray-600 dark:text-gray-400">Update the audit details and instructions.</p>
            <a href="{{ route('stock-counts.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="arrow-left" class="size-3.5"></i>Back to Audits</a>
        </div>
        @include('pages.stock-counts._feedback')
        @include('pages.stock-counts._form')
    </div>
@endsection
