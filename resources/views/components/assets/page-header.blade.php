@props(['heading', 'description', 'items' => [], 'navigation' => false])
<x-common.page-breadcrumb :pageTitle="$heading" :items="$items" />
<div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
    <p class="min-w-0 text-xs leading-5 text-gray-600 dark:text-gray-400">{{ $description }}</p>
    @if($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3">{{ $slot }}</div>
    @endif
</div>
@if($navigation)
    @include('pages.assets.partials.section-nav')
@endif
@if(session('success'))
    <x-ui.alert variant="success" :message="session('success')" />
@endif
@if(session('error'))
    <x-ui.alert variant="error" :message="session('error')" />
@endif
@if($errors->any())
    <div role="alert">
        <x-ui.alert variant="error" :message="$errors->first()" />
    </div>
@endif
