@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell :back="true"
        heading="Reset Password"
        subheading="Choose a new password for your account.">

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ old('email', $email) }}">

            <div class="space-y-5">
                {{-- New Password --}}
                <div x-data="{
                    showPassword: false,
                    pw: '',
                    get score() {
                        let s = 0;
                        if (this.pw.length >= 8) s++;
                        if (/[A-Z]/.test(this.pw)) s++;
                        if (/[0-9]/.test(this.pw)) s++;
                        if (/[^A-Za-z0-9]/.test(this.pw)) s++;
                        return s;
                    },
                    get label() { return ['Too short', 'Weak', 'Fair', 'Good', 'Strong'][this.score] ?? 'Too short'; },
                    get bar() {
                        return [
                            'bg-gray-200 dark:bg-gray-800',
                            'bg-error-500',
                            'bg-warning-500',
                            'bg-brand-500',
                            'bg-success-500',
                        ][this.score];
                    }
                }">
                    <label for="password" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        New Password<span class="text-error-500">*</span>
                    </label>
                    <div class="relative">
                        <input id="password" x-model="pw" :type="showPassword ? 'text' : 'password'" name="password"
                            autocomplete="new-password" placeholder="Enter new password" required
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

                    {{-- Strength meter --}}
                    <div class="mt-2" x-show="pw.length > 0" x-cloak>
                        <div class="flex gap-1">
                            <span class="h-1 flex-1 rounded-full transition-colors" :class="score >= 1 ? bar : 'bg-gray-200 dark:bg-gray-800'"></span>
                            <span class="h-1 flex-1 rounded-full transition-colors" :class="score >= 2 ? bar : 'bg-gray-200 dark:bg-gray-800'"></span>
                            <span class="h-1 flex-1 rounded-full transition-colors" :class="score >= 3 ? bar : 'bg-gray-200 dark:bg-gray-800'"></span>
                            <span class="h-1 flex-1 rounded-full transition-colors" :class="score >= 4 ? bar : 'bg-gray-200 dark:bg-gray-800'"></span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-text="label"></p>
                    </div>

                    @error('password')
                        <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Confirm Password --}}
                <div x-data="{ showPassword: false }">
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Confirm New Password<span class="text-error-500">*</span>
                    </label>
                    <div class="relative">
                        <input id="password_confirmation" :type="showPassword ? 'text' : 'password'"
                            name="password_confirmation" autocomplete="new-password" placeholder="Re-enter new password" required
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
                    @error('password_confirmation')
                        <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Submit --}}
                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
                    <i data-lucide="key-round" class="h-4 w-4"></i>
                    Reset Password
                </button>
            </div>
        </form>

        <p class="mt-5 text-center text-sm text-gray-700 sm:text-start dark:text-gray-400">
            Remember your password?
            <a href="{{ route('login') }}" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Sign In</a>
        </p>
    </x-auth-shell>
@endsection
