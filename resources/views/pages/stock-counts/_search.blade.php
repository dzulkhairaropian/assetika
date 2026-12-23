<form action="{{ $url }}" method="GET" class="flex flex-wrap items-center gap-2">
    @foreach(['result', 'per_page'] as $key)
        @if(request()->filled($key))<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endif
    @endforeach
    <div class="relative min-w-44 flex-1 sm:max-w-72">
        <input type="search" name="search" value="{{ request('search') }}" aria-label="Search assets" placeholder="Tag, serial or name" class="asset-input pl-8 pr-2">
        <button type="submit" aria-label="Search" class="absolute inset-y-0 left-0 grid w-8 place-items-center text-gray-500"><i data-lucide="search" class="size-3.5"></i></button>
    </div>
    @if(request()->filled('search'))
        <a href="{{ $url }}?{{ http_build_query(request()->only('result', 'per_page')) }}" class="text-xs font-medium text-brand-600 dark:text-brand-400">Clear</a>
    @endif
</form>
