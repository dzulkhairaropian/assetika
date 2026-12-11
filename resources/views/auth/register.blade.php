@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell :back="true"
        heading="Create Account"
        subheading="Set up your account to start managing company assets.">

        @if (config('app.debug'))
            <x-ui.alert variant="info" title="Public registration"
                message="Pendaftaran publik dinonaktifkan secara default. Hubungi administrator untuk pembuatan akun."
                class="mb-5" />
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="space-y-5">
                {{-- Name --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="fname" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                            First Name<span class="text-error-500">*</span>
                        </label>
                        <input type="text" id="fname" name="fname" value="{{ old('fname') }}" autocomplete="given-name"
                            placeholder="Enter first name" required
                            class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                        @error('fname')
                            <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="lname" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                            Last Name<span class="text-error-500">*</span>
                        </label>
                        <input type="text" id="lname" name="lname" value="{{ old('lname') }}" autocomplete="family-name"
                            placeholder="Enter last name" required
                            class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                        @error('lname')
                            <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Email --}}
                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Email<span class="text-error-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                        placeholder="user@company.com" required
                        class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password --}}
                <div x-data="{ showPassword: false }">
                    <label for="password" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Password<span class="text-error-500">*</span>
                    </label>
                    <div class="relative">
                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password"
                            autocomplete="new-password" placeholder="Create a password" required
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

                {{-- Confirm Password --}}
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Confirm Password<span class="text-error-500">*</span>
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        autocomplete="new-password" placeholder="Re-enter your password" required
                        class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                </div>

                {{-- Submit --}}
                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    Create Account
                </button>
            </div>
        </form>

        <p class="mt-5 text-center text-sm text-gray-700 sm:text-start dark:text-gray-400">
            Already have an account?
            <a href="{{ route('login') }}" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Sign In</a>
        </p>
    </x-auth-shell>
@endsection
