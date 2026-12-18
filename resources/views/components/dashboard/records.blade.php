@props(['title', 'description', 'columns', 'href', 'action', 'empty', 'hasRows'])

<section class="ui-panel flex flex-col overflow-hidden" data-records>
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
        <div>
            <h2 class="ui-title">{{ $title }}</h2>
            <p class="ui-muted mt-1">{{ $description }}</p>
        </div>
        @if($hasRows)
            <label class="relative w-full sm:w-36">
                <i data-lucide="search" class="pointer-events-none absolute top-3.5 left-3 text-gray-400" aria-hidden="true"></i>
                <x-ui.input type="search" class="pl-9" aria-label="Filter {{ $title }}" placeholder="Filter" />
            </label>
        @endif
    </div>
    <div class="max-h-96 overflow-auto">
        <x-ui.table compact :caption="$title" :columns="$columns">{{ $slot }}</x-ui.table>
        <div class="ui-muted px-4 py-10 text-center" role="status" @if($hasRows) hidden @endif>
            <i data-lucide="inbox" class="mx-auto mb-2" aria-hidden="true"></i>
            {{ $hasRows ? 'No matching records. Try another search.' : $empty }}
        </div>
    </div>
    @if($href)
        <div class="mt-auto border-t border-gray-100 px-5 dark:border-gray-800">
            <a class="dashboard-link inline-flex min-h-12 items-center gap-1" href="{{ $href }}">
                {{ $action }} <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    @endif
</section>
