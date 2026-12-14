@props([
    'heading' => null,
    'subheading' => null,
    'back' => false,
])

<div class="auth-shell relative min-h-dvh bg-white dark:bg-gray-900">
    <div class="flex min-h-dvh w-full flex-col lg:flex-row">
        {{-- Form Panel --}}
        <div class="flex w-full min-w-0 flex-col px-6 lg:w-1/2 lg:px-10">
            <main class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-12 pb-28 lg:py-16">
                @if ($back)
                    <a href="{{ route('login') }}"
                        class="mb-8 inline-flex min-h-11 items-center gap-1.5 text-sm text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                        <i aria-hidden="true" data-lucide="arrow-left" class="h-4 w-4"></i>
                        Back to Sign In
                    </a>
                @endif

                <a href="/" class="mb-8 inline-flex min-h-11 items-center self-start rounded-lg bg-white p-2 lg:hidden">
                    <img src="/images/assetika.png" alt="Assetika" class="h-8 w-auto" />
                </a>

                @if ($heading || $subheading)
                    <div class="mb-6 sm:mb-8">
                        @if ($heading)
                            <h1 class="mb-2 text-title-sm font-semibold text-gray-800 sm:text-title-md dark:text-white/90">
                                {{ $heading }}
                            </h1>
                        @endif
                        @if ($subheading)
                            <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">{{ $subheading }}</p>
                        @endif
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>

        {{-- Brand Panel --}}
        <div class="relative isolate hidden w-full items-center justify-center overflow-hidden bg-brand-950 lg:flex lg:w-1/2 dark:bg-white/5">
            <div aria-hidden="true"><x-common.common-grid-shape /></div>

            <div class="relative z-1 flex max-w-sm flex-col items-center px-10 text-center">
                <a href="/" class="mb-5 block rounded-xl bg-white px-5 py-3">
                    <img src="/images/assetika.png" alt="Assetika" width="180" />
                </a>
                <p class="text-gray-300 dark:text-white/60">
                    Modern and Centralized Business Asset Management System
                </p>

                <ul class="mt-8 space-y-3 text-left text-sm text-gray-300 dark:text-gray-300">
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-brand-300">
                            <i aria-hidden="true" data-lucide="check" class="h-3.5 w-3.5"></i>
                        </span>
                        Track IT &amp; general assets in one place
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-brand-300">
                            <i aria-hidden="true" data-lucide="check" class="h-3.5 w-3.5"></i>
                        </span>
                        Streamline requests, tickets &amp; maintenance
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/10 text-brand-300">
                            <i aria-hidden="true" data-lucide="check" class="h-3.5 w-3.5"></i>
                        </span>
                        Audit-ready records by design
                    </li>
                </ul>

                <p class="mt-10 text-xs text-gray-400 dark:text-gray-400">
                    &copy; {{ date('Y') }} Assetika. All rights reserved.
                </p>
            </div>
        </div>
    </div>

    {{-- Theme Toggle --}}
    <div class="fixed right-6 bottom-6 z-50">
        <button type="button" @click="$store.theme.toggle()" :aria-label="$store.theme.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
            class="inline-flex size-12 items-center justify-center rounded-full bg-brand-500 text-white shadow-lg transition-colors hover:bg-brand-600 active:scale-95">
            <svg aria-hidden="true" class="h-5 w-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
            </svg>
            <svg aria-hidden="true" class="hidden h-5 w-5 text-amber-300 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2" /><path d="M12 20v2" /><path d="m4.93 4.93 1.41 1.41" />
                <path d="m17.66 17.66 1.41 1.41" /><path d="M2 12h2" /><path d="M22 12h-2" />
                <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
            </svg>
        </button>
    </div>
</div>
