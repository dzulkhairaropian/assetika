@props(['label', 'items'])

<section aria-label="{{ $label }}" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 xl:gap-5">
    @foreach($items as [$title, $icon, $value, $url, $detail, $urgent])
        <{{ $url ? 'a' : 'div' }} @if($url) href="{{ $url }}" @endif
            @class(['ui-panel flex min-w-0 flex-col gap-1.5 p-3 sm:p-5', 'group hover:border-brand-300 dark:hover:border-brand-500' => $url])>
            <div class="flex items-center justify-between gap-1">
                <h2 class="ui-muted font-medium max-sm:text-theme-xs group-hover:text-brand-600 dark:group-hover:text-brand-300">{{ $title }}</h2>
                <span class="dashboard-icon max-sm:hidden"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
            </div>
            <div class="ui-metric wrap-anywhere">{{ is_numeric($value) ? number_format($value) : $value }}</div>
            <p @class(['text-theme-xs wrap-anywhere sm:text-theme-sm', $urgent ? 'font-medium text-error-700 dark:text-error-300' : 'text-gray-600 dark:text-gray-400'])>{{ $detail }}</p>
        </{{ $url ? 'a' : 'div' }}>
    @endforeach
</section>
