@extends('layouts.app', ['title' => $stockCount->isComplete() ? 'Audit Results' : 'Audit Details'])

@section('content')
    @php
        $closed = $stockCount->isComplete();
        $pending = $stockCount->items_count - $stockCount->verified_count;
        $filters = ['all' => 'All Assets', 'pending' => 'Pending'] + $results;
        $selectedResult = request('result', 'all');
    @endphp
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="{{ $closed ? 'Audit Results' : 'Audit Details' }}" :items="[['label' => 'Stock Audit', 'url' => route('stock-counts.index')]]" />
        @include('pages.stock-counts._feedback')

        <section class="asset-surface  space-y-3 p-4 text-xs text-gray-700 dark:text-gray-300">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0 flex-1 basis-64 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold break-words text-gray-900 dark:text-white">{{ $stockCount->name }}</h2>
                        @include('pages.stock-counts._status')
                    </div>
                    <p>{{ $stockCount->location?->name ?? 'All Locations' }} · {{ $stockCount->createdBy?->name }} · {{ $stockCount->start_date->format('d M Y') }}@if($stockCount->end_date) – {{ $stockCount->end_date->format('d M Y') }}@endif</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @unless($closed)
                        <a href="{{ route('stock-counts.add-assets', $stockCount) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="plus" class="size-3.5"></i>Add Assets</a>
                        <a href="{{ route('stock-counts.edit', $stockCount) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="edit-3" class="size-3.5"></i>Edit</a>
                        @if($stockCount->items_count && ! $pending)
                            <form action="{{ route('stock-counts.complete', $stockCount) }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Complete Audit</button>
                            </form>
                        @endif
                    @endunless
                    <a href="{{ route('stock-counts.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Back to Audits</a>
                </div>
            </div>
            @if($stockCount->notes)
                <p class="whitespace-pre-line break-words">{{ $stockCount->notes }}</p>
            @endif
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-gray-100 pt-3 dark:border-gray-800">
                <div class="w-48">
                    <span class="sr-only">Verified</span>
                    @include('pages.stock-counts._progress')
                </div>
                <span><strong>{{ $pending }}</strong> pending</span>
                <span><strong>{{ $stockCount->flagged_count }}</strong> flagged</span>
                @if(! $closed && $pending)
                    <span class="text-gray-500 dark:text-gray-400">Verifying the last pending asset closes this audit.</span>
                @endif
            </div>
        </section>

        <section class="asset-surface">
            <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                <nav aria-label="Filter verification results" class="inline-flex max-w-full gap-0.5 overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
                    @foreach($filters as $key => $caption)
                        @php
                            $active = $key === $selectedResult;
                            $count = $key === 'all' ? $counts->sum() : $counts->get($key === 'pending' ? '' : $key, 0);
                            $query = request()->only('search', 'per_page');
                            if ($key !== 'all') $query['result'] = $key;
                        @endphp
                        <a href="{{ route('stock-counts.show', ['stock_count' => $stockCount] + $query) }}" @if($active) aria-current="page" @endif
                           class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium {{ $active ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200' }}">
                            {{ $caption }} <span class="font-semibold tabular-nums">{{ $count }}</span>
                        </a>
                    @endforeach
                </nav>
                @include('pages.stock-counts._search', ['url' => route('stock-counts.show', $stockCount)])
            </div>

            <div class="overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th scope="col">Asset</th>
                            <th scope="col">Current Location</th>
                            <th scope="col">Expected</th>
                            <th scope="col">Result</th>
                            <th scope="col">Verified By</th>
                            @unless($closed)<th class="text-right" scope="col">Actions</th>@endunless
                        </tr>
                    </thead>
                    @forelse($items as $item)
                        @php
                            $asset = $item->asset;
                            $retry = $errors->any() && old('item_id') == $item->id;
                            $tone = match ($item->found_status) {
                                'found' => 'bg-green-50 text-green-800 dark:bg-green-950 dark:text-green-300',
                                'missing', 'damaged' => 'bg-red-50 text-red-800 dark:bg-red-950 dark:text-red-300',
                                'transferred' => 'bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
                                default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                            };
                        @endphp
                        <tbody class="border-b border-gray-100 dark:border-gray-800" @if(! $closed) x-data="{ open: @js($retry) }" @endif>
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.03]">
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 min-w-44 max-w-xs break-words">
                                    @if($asset && ! $asset->trashed())
                                        <a class="font-mono font-semibold text-brand-600 hover:underline dark:text-brand-400" href="{{ route('assets.show', $asset) }}">{{ $asset->asset_tag }}</a>
                                    @else
                                        <span>{{ $asset ? $asset->asset_tag.' (Archived)' : 'Restricted asset' }}</span>
                                    @endif
                                    <p class="mt-0.5 text-gray-600 dark:text-gray-400">{{ $asset?->name }}</p>
                                </td>
                                <td data-label="Current Location">{{ $asset?->location?->name ?? '—' }}</td>
                                <td data-label="Expected">{{ Str::headline($item->expected_status) }}</td>
                                <td class="max-w-xs min-w-32" data-label="Result">
                                    <span class="inline-flex rounded-full px-2 py-1 font-medium {{ $tone }}">{{ $results[$item->found_status] ?? 'Pending' }}</span>
                                    @if($asset && $item->notes)<p class="mt-1 whitespace-pre-line break-words">{{ $item->notes }}</p>@endif
                                </td>
                                <td data-label="Verified By">
                                    <span>{{ $item->verifiedBy?->name ?? '—' }}</span>
                                    <p class="mt-0.5 whitespace-nowrap text-gray-500 dark:text-gray-400">{{ $item->verified_at?->format('d M Y, H:i') }}</p>
                                </td>
                                @unless($closed)
                                    <td class="asset-wide ui-directory-actions text-right">
                                        @if($asset)
                                            <button type="button" x-ref="trigger" @click="open = !open; if (open) $nextTick(() => $refs.result.focus())"
                                                :aria-expanded="open" aria-controls="verify-{{ $item->id }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">{{ $item->found_status ? 'Revise' : 'Verify' }}</button>
                                        @endif
                                    </td>
                                @endunless
                            </tr>
                            @if(! $closed && $asset)
                                <tr id="verify-{{ $item->id }}" x-show="open" x-cloak @keydown.escape="open = false; $refs.trigger.focus()" class="empty-row">
                                    <td colspan="6" class="bg-gray-50 px-4 py-3 dark:bg-gray-950">
                                        <form method="POST" action="{{ route('stock-counts.items.verify', [$stockCount, $item]) }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                                            <label class="flex flex-col gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                                                <span>Result for {{ $asset->asset_tag }}</span>
                                                <select name="found_status" x-ref="result" required class="asset-input">
                                                    <option value="">Select result</option>
                                                    @foreach($results as $key => $caption)
                                                        <option value="{{ $key }}" @selected(($retry ? old('found_status') : $item->found_status) === $key)>{{ $caption }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label class="flex flex-col gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 min-w-44 flex-1">
                                                <span>Verification Notes</span>
                                                <input name="notes" maxlength="1000" value="{{ $retry ? old('notes') : $item->notes }}" placeholder="Condition, actual location or follow-up" class="asset-input">
                                            </label>
                                            <button type="submit" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">{{ ! $item->found_status && $pending === 1 ? 'Save & Complete Audit' : 'Save Result' }}</button>
                                            <button type="button" @click="open = false; $refs.trigger.focus()" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</button>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @empty
                        <tbody><x-empty-state :columns="$closed ? 5 : 6" title="No assets in this audit"
                            description="Assets included in this audit will appear here." /></tbody>
                    @endforelse
                </table>
            </div>
            <x-common.table-pagination :paginator="$items" />
        </section>
    </div>
@endsection
