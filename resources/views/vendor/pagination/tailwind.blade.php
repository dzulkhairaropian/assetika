@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-theme-sm text-gray-600 dark:text-gray-400">
            Showing
            @if ($paginator->firstItem())
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ $paginator->firstItem() }}</span>
                to
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ $paginator->lastItem() }}</span>
            @else
                {{ $paginator->count() }}
            @endif
            of
            <span class="font-medium text-gray-700 dark:text-gray-300">{{ $paginator->total() }}</span>
            results
        </p>

        <div class="flex items-center gap-1">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="flex size-9 shrink-0 pointer-coarse:size-11 cursor-not-allowed items-center justify-center rounded-control border border-gray-300 bg-white text-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-600">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex size-9 shrink-0 pointer-coarse:size-11 items-center justify-center rounded-control border border-gray-300 bg-white text-gray-600 transition-colors hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:border-brand-500 dark:hover:text-brand-400" aria-label="{{ __('pagination.previous') }}">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i>
                </a>
            @endif

            {{-- Page Numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="flex size-9 shrink-0 pointer-coarse:size-11 items-center justify-center text-theme-sm text-gray-600 dark:text-gray-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="flex size-9 shrink-0 pointer-coarse:size-11 items-center justify-center rounded-control bg-brand-500 text-theme-sm font-medium text-on-brand">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="flex size-9 shrink-0 pointer-coarse:size-11 items-center justify-center rounded-control border border-gray-300 bg-white text-theme-sm font-medium text-gray-700 transition-colors hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:border-brand-500 dark:hover:text-brand-400" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex size-9 shrink-0 pointer-coarse:size-11 items-center justify-center rounded-control border border-gray-300 bg-white text-gray-600 transition-colors hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:border-brand-500 dark:hover:text-brand-400" aria-label="{{ __('pagination.next') }}">
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                </a>
            @else
                <span aria-disabled="true" class="flex size-9 shrink-0 pointer-coarse:size-11 cursor-not-allowed items-center justify-center rounded-control border border-gray-300 bg-white text-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-600">
                    <i data-lucide="chevron-right" class="h-4 w-4"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
