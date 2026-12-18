@props(['paginator', 'sizes' => [10, 25, 50, 100, 250, 500]])

@php
    $filters = request()->query();
    unset($filters['per_page'], $filters[$paginator->getPageName()]);
@endphp
<div class="flex flex-col gap-3 border-t border-gray-100 p-3 sm:flex-row sm:items-center sm:justify-between sm:p-4 dark:border-gray-800">
    <form action="{{ url()->current() }}" method="GET" x-data @change="$el.requestSubmit()"
          class="flex shrink-0 items-center gap-2 text-theme-sm font-medium text-gray-600 dark:text-gray-300">
        {{-- Preserve array filters and reset the page by omitting the page parameter. --}}
        @foreach(array_filter(explode('&', http_build_query($filters))) as $pair)
            @php [$key, $value] = explode('=', $pair, 2); @endphp
            <input type="hidden" name="{{ urldecode($key) }}" value="{{ urldecode($value) }}">
        @endforeach
        <label for="table-page-size">Per page</label>
        <select id="table-page-size" name="per_page"
                class="ui-input w-auto cursor-pointer px-3">
            @foreach($sizes as $size)
                <option value="{{ $size }}" @selected($paginator->perPage() === $size)>{{ $size }}</option>
            @endforeach
        </select>
        <button type="submit" x-show="false" class="font-semibold text-brand-600">Apply</button>
    </form>
    <div class="min-w-0 overflow-x-auto">
        @if($paginator->hasPages())
            {{ $paginator->links() }}
        @else
            <span class="text-theme-sm text-gray-600 dark:text-gray-400">{{ number_format($paginator->total()) }} {{ Str::plural('result', $paginator->total()) }}</span>
        @endif
    </div>
</div>
