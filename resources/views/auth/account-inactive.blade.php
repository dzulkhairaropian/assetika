@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell
        heading="Account Inactive"
        subheading="Your account is currently deactivated.">

        <div class="rounded-xl border border-gray-200 bg-gray-50 p-6 text-center dark:border-gray-800 dark:bg-gray-950/60">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-error-500/10 text-error-500">
                <i data-lucide="shield-off" class="h-7 w-7"></i>
            </div>
            <h2 class="mb-2 text-base font-semibold text-gray-800 dark:text-white/90">
                Access has been suspended
            </h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                This account can no longer sign in. If you believe this is a mistake, contact your
                administrator to restore access.
            </p>
        </div>

        <div class="mt-6 space-y-3">
            <a href="mailto:it-support@company.com"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
                <i data-lucide="mail" class="h-4 w-4"></i>
                Contact Administrator
            </a>
            <a href="{{ route('login') }}"
                class="flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-900">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back to Sign In
            </a>
        </div>
    </x-auth-shell>
@endsection
