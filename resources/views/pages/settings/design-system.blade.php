@extends('layouts.app', ['title' => 'Design System'])

@section('content')
    @php
        $sections = [
            'foundations' => ['Foundations', 'palette'],
            'components' => ['Components', 'blocks'],
            'data' => ['Data Display', 'table-2'],
        ];
        $section = request()->query('section');
        $section = is_string($section) && isset($sections[$section]) ? $section : 'foundations';
    @endphp

    <div class="space-y-5 text-theme-sm text-gray-800 md:space-y-6 dark:text-gray-100">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="ui-page-title">Design System</h1>
                <p class="ui-muted mt-1">Preview Assetika’s shared styles and components with the current brand color.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="outline" x-data @click="$store.theme.toggle()">
                    <span class="inline-flex items-center gap-2 dark:hidden">
                        <i data-lucide="moon" class="size-4" aria-hidden="true"></i> Dark mode
                    </span>
                    <span class="hidden items-center gap-2 dark:inline-flex">
                        <i data-lucide="sun" class="size-4" aria-hidden="true"></i> Light mode
                    </span>
                </x-ui.button>
                <x-ui.button :href="route('settings.index')">
                    <i data-lucide="settings" class="size-4" aria-hidden="true"></i> System Settings
                </x-ui.button>
            </div>
        </header>

        <nav aria-label="Design system sections" class="flex gap-4 border-b border-gray-200 sm:gap-7 dark:border-gray-800">
            @foreach($sections as $key => [$label, $icon])
                <a @if($key === $section) aria-current="page" @endif
                    href="{{ route('settings.design-system', ['section' => $key]) }}"
                    class="-mb-px inline-flex min-h-11 items-center gap-2 border-b-2 border-transparent pb-2 text-theme-xs font-medium text-gray-600 hover:text-gray-900 aria-[current=page]:border-brand-500 aria-[current=page]:text-brand-600 sm:text-theme-sm dark:text-gray-400 dark:hover:text-white dark:aria-[current=page]:text-brand-400">
                    <i data-lucide="{{ $icon }}" aria-hidden="true" class="hidden size-4 sm:block"></i>{{ $label }}
                </a>
            @endforeach
        </nav>

        @include('pages.settings.design-system.'.$section)
    </div>
@endsection
