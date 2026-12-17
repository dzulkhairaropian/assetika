@props(['title', 'description', 'columns', 'href', 'action', 'empty', 'hasRows'])

<section class="it-panel flex flex-col overflow-hidden" data-records>
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
        <div>
            <h2 class="it-title">{{ $title }}</h2>
            <p class="it-muted mt-1">{{ $description }}</p>
        </div>
        @if($hasRows)
            <label class="relative w-full sm:w-36">
                <i data-lucide="search" class="pointer-events-none absolute top-3 left-3 text-gray-400" aria-hidden="true"></i>
                <input class="asset-input pl-9" type="search" aria-label="Filter {{ $title }}" placeholder="Filter">
            </label>
        @endif
    </div>
    <div class="max-h-96 overflow-auto">
        <table class="asset-grid">
            <caption class="sr-only">{{ $title }}</caption>
            <thead class="sticky top-0 z-1">
                <tr>
                    @foreach($columns as $column)
                        <th scope="col">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>{{ $slot }}</tbody>
        </table>
        <div class="it-muted px-4 py-10 text-center" role="status" @if($hasRows) hidden @endif>
            <i data-lucide="inbox" class="mx-auto mb-2" aria-hidden="true"></i>
            {{ $hasRows ? 'No matching records. Try another search.' : $empty }}
        </div>
    </div>
    <div class="mt-auto border-t border-gray-100 px-5 dark:border-gray-800">
        <a class="it-link inline-flex min-h-12 items-center gap-1" href="{{ $href }}">
            {{ $action }} <i data-lucide="arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</section>
