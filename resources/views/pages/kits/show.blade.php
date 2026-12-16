@extends('layouts.app')

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Kit Details" :items="[['label' => 'Asset Kits', 'url' => route('kits.index')], ['label' => $kit->name]]" />
        @include('pages.kits._feedback')
        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 flex flex-wrap items-center justify-between gap-3 p-4">
            <div class="min-w-0 flex-1 basis-64 space-y-1 break-words">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $kit->name }}</h2>
                @if($kit->description)<p class="text-xs whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $kit->description }}</p>@endif
                <p class="text-xs text-gray-500 dark:text-gray-400">Created {{ $kit->created_at?->format('d M Y') }} · Updated {{ $kit->updated_at?->format('d M Y') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($ready)
                    <a href="{{ route('kits.checkout-form', $kit) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="log-out" class="size-3.5"></i>Checkout Kit</a>
                @endif
                <a href="{{ route('kits.edit', $kit) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="edit-3" class="size-3.5"></i>Edit Kit</a>
                <a href="{{ route('kits.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Back to Kits</a>
            </div>
        </div>
        @include('pages.kits._items')
    </div>
@endsection
