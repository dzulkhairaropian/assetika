@extends('layouts.fullscreen-layout')
@section('title', 'Sign In')

@section('content')
    <x-auth-shell heading="Sign In" subheading="Enter your email and password to access your workspace.">
        @if (session('registration_success'))
            <div role="status"><x-ui.alert :auto-close="false" variant="success" :message="session('registration_success')" class="mb-6" /></div>
        @endif
        @if (session('success'))
            <div role="status"><x-ui.alert :auto-close="false" variant="success" :message="session('success')" class="mb-6" /></div>
        @endif
        @if (session('status'))
            <div role="status"><x-ui.alert :auto-close="false" variant="success" :message="session('status')" class="mb-6" /></div>
        @endif
        <form method="POST" action="{{ route('login') }}" x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true" @pageshow.window="submitting = false" :aria-busy="submitting" class="space-y-6">
            @csrf
            <x-auth-field name="email" label="Email Address" type="email" :value="old('email')" autocomplete="username" placeholder="you@company.com" maxlength="255" />
            <x-auth-field name="password" label="Password" type="password" autocomplete="current-password" placeholder="Enter your password" />
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <label for="remember" class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember')) class="size-5 rounded border-gray-300 accent-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500" />
                    Keep me logged in
                </label>
                <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">Forgot password?</a>
            </div>
            <x-auth-submit label="Sign In" pending="Signing in..." />
        </form>
        <div class="my-6 flex items-center gap-4" aria-hidden="true">
            <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>
            <span class="text-sm text-gray-500 dark:text-gray-400">Or continue with</span>
            <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>
        </div>
        <button type="button" disabled aria-describedby="microsoft-status"
            class="flex min-h-11 w-full cursor-not-allowed items-center justify-center gap-3 rounded-lg border border-gray-300 bg-gray-50 px-4 py-3 text-sm font-medium text-gray-600 dark:border-gray-700 dark:bg-white/5 dark:text-gray-400">
            <svg class="size-5" viewBox="0 0 21 21" aria-hidden="true">
                <rect x="1" y="1" width="9" height="9" fill="#f25022" />
                <rect x="11" y="1" width="9" height="9" fill="#7fba00" />
                <rect x="1" y="11" width="9" height="9" fill="#00a4ef" />
                <rect x="11" y="11" width="9" height="9" fill="#ffb900" />
            </svg>
            Sign in with Microsoft
        </button>
        <p id="microsoft-status" class="mt-2 text-center text-sm text-gray-500 dark:text-gray-400">Microsoft single sign-on is not available yet.</p>
        <p class="mt-6 text-sm text-gray-500 dark:text-gray-400">Need an account? Contact your administrator.</p>
    </x-auth-shell>
@endsection
