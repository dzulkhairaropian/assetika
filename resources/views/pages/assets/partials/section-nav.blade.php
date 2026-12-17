@php
    $sections = [
        ['label' => 'Inventory', 'route' => 'assets.index', 'active' => request()->routeIs('assets.index')],
        ['label' => 'Replacements', 'route' => 'assets.replacements', 'active' => request()->routeIs('assets.replacements')],
        ['label' => 'Customer Placements', 'route' => 'placements.index', 'active' => request()->routeIs('placements.*')],
        ['label' => 'Transactions', 'route' => 'asset-transactions.index', 'active' => request()->routeIs('asset-transactions.index')],
        ['label' => 'Transfers', 'route' => 'asset-transfers.index', 'active' => request()->routeIs('asset-transfers.*')],
    ];
@endphp

<nav aria-label="Asset management sections" class="flex max-w-full gap-1 overflow-x-auto border-b border-gray-200 dark:border-gray-800">
    @foreach($sections as $section)
        @continue($section['route'] === 'placements.index' && !auth()->user()->hasAnyRole(['super_admin', 'group_admin', 'it_admin']))
        <a href="{{ route($section['route']) }}"
           @if($section['active']) aria-current="page" @endif
           class="-mb-px inline-flex shrink-0 items-center border-b-2 px-3 py-2 text-xs font-semibold transition-colors focus-visible:rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-500 {{ $section['active'] ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-900 dark:text-gray-400 dark:hover:border-gray-600 dark:hover:text-white' }}">
            {{ $section['label'] }}
        </a>
    @endforeach
</nav>
