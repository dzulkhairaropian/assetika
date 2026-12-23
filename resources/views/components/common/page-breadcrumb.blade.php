@props(['pageTitle' => 'Page', 'items' => [], 'dashboardRoute' => null])
<div class="mb-4 flex min-w-0 flex-wrap items-center justify-between gap-x-4 gap-y-1.5">
    <h1 class="ui-page-title min-w-0 wrap-anywhere">{{ $pageTitle }}</h1>
    <nav class="min-w-0" aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-xs text-gray-600 sm:text-theme-sm dark:text-gray-400">
            @foreach([['label' => 'Home', 'url' => url('/')], ...$items] as $item)
                <li class="inline-flex min-w-0 items-center gap-1.5 wrap-anywhere">
                    @if(isset($item['url']))
                        <a class="rounded hover:text-brand-600 focus-visible:outline-brand-500 dark:hover:text-brand-300" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @else
                        {{ $item['label'] }}
                    @endif
                    <i data-lucide="chevron-right" class="size-3.5 shrink-0" aria-hidden="true"></i>
                </li>
            @endforeach
            <li aria-current="page" class="min-w-0 font-medium wrap-anywhere text-gray-800 dark:text-white/90">{{ $pageTitle }}</li>
        </ol>
    </nav>
</div>
