@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell
        heading="Sign In"
        subheading="Enter your email and password to access your workspace.">

        @if (session('registration_success'))
            <x-ui.alert variant="success" title="Registration successful" :message="session('registration_success')" class="mb-5" />
        @endif

        @if (session('success'))
            <x-ui.alert variant="success" :message="session('success')" class="mb-5" />
        @endif

        @if (session('status'))
            <x-ui.alert variant="info" :message="session('status')" class="mb-5" />
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="space-y-5">
                {{-- Email --}}
                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Email Address<span class="text-error-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username"
                        placeholder="user@company.com" required autofocus
                        class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div>
                    <label for="password" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Password<span class="text-error-500">*</span>
                    </label>
                    <div x-data="{ showPassword: false }" class="relative">
                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password"
                            autocomplete="current-password" placeholder="••••••••" required
                            class="h-11 w-full rounded-lg border border-gray-300 bg-white py-2.5 pr-11 pl-4 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                        <button type="button" @click="showPassword = !showPassword"
                            class="absolute top-1/2 right-3 -translate-y-1/2 p-1.5 text-gray-400 transition-colors hover:text-gray-600 active:scale-95 dark:hover:text-gray-300"
                            aria-label="Toggle password visibility">
                            <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <svg x-show="showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                                <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
                                <path d="M14.084 14.158a10.745 10.745 0 0 1-12.022-1.81 1 1 0 0 1 0-.696 10.747 10.747 0 0 1 4.225-4.225" />
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                                <line x1="2" y1="2" x2="22" y2="22" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Remember + Forgot --}}
                <div class="flex items-center justify-between">
                    <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-gray-700 select-none dark:text-gray-400">
                        <input type="checkbox" id="remember" name="remember"
                            class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 focus:ring-offset-0 dark:border-gray-700 dark:bg-gray-950" />
                        Keep me logged in
                    </label>
                    <a href="{{ route('password.request') }}" class="text-sm text-brand-500 hover:text-brand-600 dark:text-brand-400">
                        Forgot password?
                    </a>
                </div>

                {{-- Submit --}}
                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
                    <i data-lucide="log-in" class="h-4 w-4"></i>
                    Sign In
                </button>
            </div>
        </form>

        {{-- SSO --}}
        <div class="my-6 flex items-center gap-3">
            <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>
            <span class="text-xs font-medium tracking-wide text-gray-400 uppercase dark:text-gray-500">or continue with</span>
            <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>
        </div>
        <button type="button" disabled title="Single sign-on akan tersedia pada rilis berikutnya"
            class="flex w-full cursor-not-allowed items-center justify-center gap-2.5 rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-semibold text-gray-700 opacity-70 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
            <svg class="h-4 w-4" viewBox="0 0 21 21" aria-hidden="true">
                <rect x="1" y="1" width="9" height="9" fill="#f25022" />
                <rect x="11" y="1" width="9" height="9" fill="#7fba00" />
                <rect x="1" y="11" width="9" height="9" fill="#00a4ef" />
                <rect x="11" y="11" width="9" height="9" fill="#ffb900" />
            </svg>
            Sign in with Microsoft
        </button>

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
            Need an account? Contact your administrator.
        </p>
    </x-auth-shell>
@endsection
