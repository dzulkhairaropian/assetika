@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell :back="true"
        heading="Forgot Password"
        subheading="Enter the email linked to your account and we'll send you a reset link.">

        @if (session('status'))
            <x-ui.alert variant="success" :message="session('status')" class="mb-5" />
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="space-y-5">
                {{-- Email --}}
                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Email<span class="text-error-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                        placeholder="user@company.com" required autofocus
                        class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-error-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Submit --}}
                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
                    <i data-lucide="send" class="h-4 w-4"></i>
                    Send Reset Link
                </button>
            </div>
        </form>

        <p class="mt-5 text-center text-sm text-gray-700 sm:text-start dark:text-gray-400">
            Remember your password?
            <a href="{{ route('login') }}" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Sign In</a>
        </p>
    </x-auth-shell>
@endsection
