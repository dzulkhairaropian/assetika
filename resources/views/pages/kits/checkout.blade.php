@extends('layouts.app')

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Checkout Kit" :items="[['label' => 'Asset Kits', 'url' => route('kits.index')], ['label' => $kit->name, 'url' => route('kits.show', $kit)]]" />
        <p class="-mt-3 text-xs text-gray-600 dark:text-gray-400">Review all items in <strong>{{ $kit->name }}</strong> before assigning them together.</p>
        @include('pages.kits._feedback')
        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_360px]">
            @include('pages.kits._items')
            <form action="{{ route('kits.checkout', $kit) }}" method="POST" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 grid gap-3 p-4 xl:sticky xl:top-24"
                  x-data="{ submitting: false }" @submit="if (submitting) $event.preventDefault(); submitting = true">
                @csrf
                <input type="hidden" name="revision" value="{{ $revision }}">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Assignment</h2>
                @if($ready)
                    <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                        <span>Recipient <span class="text-red-600">*</span></span>
                        <select name="user_id" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                            <option value="">Select a user</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </label>
                    @foreach($kit->components as $part)
                        <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                            <span>Host for {{ $part->component_tag ?: $part->name }} <span class="text-red-600">*</span></span>
                            <select name="hosts[{{ $part->id }}]" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                                @if($kit->assets->count() > 1)<option value="">Select a host asset</option>@endif
                                @foreach($kit->assets as $asset)
                                    <option value="{{ $asset->id }}" @selected(old("hosts.$part->id") == $asset->id)>{{ $asset->asset_tag }} · {{ $asset->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                    @if($kit->consumables->isNotEmpty())
                        <p class="text-xs text-gray-600 dark:text-gray-400">Checkout deducts the listed supplies from inventory.</p>
                    @endif
                    <button type="submit" :disabled="submitting" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">Confirm Checkout</button>
                @else
                    <p class="text-xs text-gray-600 dark:text-gray-400">Resolve unavailable items before checkout. No items will be assigned separately.</p>
                    <a href="{{ route('kits.edit', $kit) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">Edit Kit</a>
                @endif
                <a href="{{ route('kits.show', $kit) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</a>
            </form>
        </div>
    </div>
@endsection
