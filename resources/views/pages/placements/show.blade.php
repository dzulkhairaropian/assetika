@extends('layouts.app', ['title' => 'Placement Details'])

@section('content')
@php
    $record = $placement->handover_snapshot;
    $today = today()->toDateString();
@endphp
<div class="space-y-4" x-data>
    <x-common.page-breadcrumb :pageTitle="$record['tag']" :items="[['label' => 'Customer Placements', 'url' => route('placements.index')]]" />
    <div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
        <a class="placement-link inline-flex items-center gap-1.5" href="{{ route('placements.index') }}"><i data-lucide="arrow-left" class="size-3.5"></i>Back to Placements</a>
        @if($placement->active)
            <button class="placement-action" type="button" aria-controls="placement-return" @click="$refs.receipt.open = true; $refs.receipt.querySelector('summary').focus()">
                <i data-lucide="arrow-left-right" class="size-4"></i>Return or replace
            </button>
        @endif
    </div>
    @include('pages.placements.feedback')
    <div class="grid gap-4 lg:grid-cols-5">
        <section class="placement-panel lg:col-span-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold">{{ $placement->site->customer->name }} / {{ $placement->site->name }}</h2>
                <x-ui.badge size="sm" :color="match($placement->state) { 'Overdue' => 'error', 'Due Soon' => 'warning', 'Active' => 'success', default => 'gray' }">{{ $placement->state }}</x-ui.badge>
            </div>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-xs wrap-anywhere">
                <dt>Asset</dt>
                <dd>
                    @if($placement->asset && !$placement->asset->trashed())
                        <a class="placement-link" href="{{ route('assets.show', $placement->asset) }}">{{ $record['tag'] }}</a>
                    @else
                        {{ $record['tag'] }}
                    @endif
                    &middot; {{ $record['model'] }} {{ $record['serial'] }}
                </dd>
                <dt>Owner</dt><dd>{{ $record['owner'] }}</dd>
                <dt>Site address</dt><dd>{{ $placement->site->address }}</dd>
                <dt>Customer PIC</dt><dd>{{ $placement->customer_pic }} &middot; {{ $placement->contact }}</dd>
                <dt>Internal PIC</dt><dd>{{ $placement->internalPic->name }}</dd>
                <dt>Purpose</dt><dd>{{ App\Models\AssetPlacement::PURPOSES[$placement->purpose] }}</dd>
                @if($placement->instrument)<dt>Instrument</dt><dd>{{ $placement->instrument }}</dd>@endif
                <dt>Placed</dt><dd>{{ $placement->placed_at->format('d M Y') }} by {{ $record['issued_by'] }}</dd>
                <dt>Expected return</dt><dd>{{ $placement->expected_return_date?->format('d M Y') ?? 'Open-ended' }}</dd>
                @if($placement->notes)<dt>Notes</dt><dd>{{ $placement->notes }}</dd>@endif
                @if($placement->returned_at)
                    <dt>Returned</dt><dd>{{ $placement->returned_at->format('d M Y') }} to {{ $placement->received_by }}</dd>
                    <dt>Condition</dt><dd>{{ $placement->return_condition }}</dd>
                @endif
                @foreach(['previousPlacement' => 'Replaces', 'replacement' => 'Replaced by'] as $relation => $label)
                    @if($linked = $placement->{$relation})
                        <dt>{{ $label }}</dt><dd><a class="placement-link" href="{{ route('placements.show', $linked) }}">{{ $linked->handover_number }}</a></dd>
                    @endif
                @endforeach
            </dl>
            @if($placement->active)
                <details class="border-t border-gray-200 pt-3 dark:border-gray-700">
                    <summary class="placement-link">Set or extend return date</summary>
                    <form class="mt-3 flex flex-wrap items-end gap-2" method="POST" action="{{ route('placements.extend', $placement) }}">
                        @csrf @method('PATCH')
                        <label class="placement-field">New return date
                            <input type="date" class="placement-input" name="expected_return_date" min="{{ today()->max($placement->expected_return_date ?? today())->copy()->addDay()->toDateString() }}" required>
                        </label>
                        <button class="placement-action">Save Date</button>
                    </form>
                </details>
            @endif
        </section>
        <section id="documents" class="placement-panel scroll-mt-24 lg:col-span-2">
            <h2 class="font-semibold">Handover &amp; documents</h2>
            @unless($placement->signed_path)
                <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Download the handover PDF and have both parties sign it. Upload the signed copy below.</p>
            @endunless
            <div class="flex flex-col items-start gap-2">
                <a class="placement-primary" href="{{ route('placements.document', [$placement, 'handover']) }}"><i data-lucide="download" class="size-4"></i>{{ $placement->handover_number }} &middot; PDF</a>
                @if($placement->return_number)
                    <a class="placement-action" href="{{ route('placements.document', [$placement, 'return']) }}"><i data-lucide="download" class="size-4"></i>{{ $placement->return_number }} &middot; PDF</a>
                @endif
                @if($placement->signed_path)
                    <a class="placement-link" href="{{ route('placements.signed', $placement) }}">Download signed handover</a>
                @else
                    <form method="POST" enctype="multipart/form-data" class="mt-2 w-full space-y-3" action="{{ route('placements.upload', $placement) }}">
                        @csrf
                        <label class="placement-field">Signed handover &middot; PDF, JPG or PNG up to 5 MB
                            <input class="placement-input file:mr-2 file:font-semibold file:text-brand-600 dark:file:text-brand-300" type="file" name="signed" accept=".pdf,.jpg,.jpeg,.png" required>
                        </label>
                        <button class="placement-action">Upload Signed Copy</button>
                    </form>
                @endif
            </div>
        </section>
    </div>
    @if($placement->active)
        <details id="placement-return" x-ref="receipt" class="placement-panel" @if($errors->hasAny(['returned_at','return_condition','replacement_asset_id'])) open @endif>
            <summary class="cursor-pointer font-semibold">Return or replace asset</summary>
            <form method="POST" action="{{ route('placements.return', $placement) }}" class="grid gap-4 md:grid-cols-2"
                onsubmit="return confirm('Record the return and close this placement? A selected replacement will receive a new handover.')">
                @csrf
                <label class="placement-field">Return date *
                    <input type="date" class="placement-input" name="returned_at" min="{{ $placement->placed_at->toDateString() }}" max="{{ $today }}" value="{{ old('returned_at', $today) }}" required>
                </label>
                <x-form.searchable-select name="replacement_asset_id" label="Replacement unit (optional)" :options="$assets->all()" :selected="old('replacement_asset_id')" placeholder="Return only" />
                <label class="placement-field md:col-span-2">Condition and accessories received *
                    <input class="placement-input" name="return_condition" value="{{ old('return_condition') }}" maxlength="300" required>
                </label>
                <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs">The asset keeps its current condition. Mark damage or start maintenance in Asset Details before returning a faulty unit.</p>
                    <button class="placement-primary">Record Return</button>
                </div>
            </form>
        </details>
    @endif
</div>
@endsection
