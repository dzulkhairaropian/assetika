@php
    $editing = $stockCount->exists;
    $fixedLocation = $stockCount->items_count > 0;
@endphp
<form action="{{ $editing ? route('stock-counts.update', $stockCount) : route('stock-counts.store') }}" method="POST"
      class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_360px]">
    @csrf
    @if($editing) @method('PUT') @endif

    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 grid gap-3 p-4 sm:grid-cols-2">
        <h2 class="text-sm font-semibold text-gray-900 sm:col-span-2 dark:text-white">Audit Details</h2>
        <label class="flex flex-col gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 sm:col-span-2">
            <span>Audit Name <span class="text-red-600">*</span></span>
            <input name="name" required maxlength="255" value="{{ old('name', $stockCount->name ?? 'Stock Audit '.today()->format('F Y')) }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
        </label>
        <label class="flex flex-col gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
            <span>Location</span>
            <select name="location_id" @disabled($fixedLocation) class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white disabled:opacity-75">
                <option value="">All Locations</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}" @selected(($fixedLocation ? $stockCount->location_id : old('location_id', $stockCount->location_id)) == $location->id)>{{ $location->name }}</option>
                @endforeach
            </select>
            @if($fixedLocation)<span class="block font-normal text-gray-500 dark:text-gray-400">Location is fixed once assets are added.</span>@endif
        </label>
        <label class="flex flex-col gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
            <span>Start Date <span class="text-red-600">*</span></span>
            <input type="date" name="start_date" required value="{{ old('start_date', ($stockCount->start_date ?? today())->toDateString()) }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white dark:scheme-dark">
        </label>
        <label class="flex flex-col gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 sm:col-span-2">
            <span>Audit Notes</span>
            <textarea name="notes" rows="3" placeholder="Instructions, team or exclusions" class="py-2 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">{{ old('notes', $stockCount->notes) }}</textarea>
        </label>
    </section>

    <aside class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 grid gap-3 p-4 xl:sticky xl:top-24">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Actions</h2>
            @if($editing) @include('pages.stock-counts._status') @endif
        </div>
        <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">{{ $fixedLocation ? 'Changes apply to this audit only. Existing verification results are preserved.' : 'Add assets after saving. The audit stays in draft until you add the first asset.' }}</p>
        <button type="submit" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="save" class="size-3.5"></i>{{ $editing ? 'Update Audit' : 'Create Audit' }}</button>
        <a href="{{ $editing ? route('stock-counts.show', $stockCount) : route('stock-counts.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</a>
    </aside>
</form>
