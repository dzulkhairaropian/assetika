@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell :back="true"
        heading="Two-Factor Authentication"
        subheading="Confirm your identity to continue.">

        <div x-data="{ mode: 'otp' }">
            <div class="mb-6 flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-950/60">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-500/10 text-brand-500">
                    <i data-lucide="smartphone" class="h-5 w-5"></i>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Open your authenticator app and enter the 6-digit code shown for
                    <span class="font-medium text-gray-800 dark:text-gray-200">Assetika</span>.
                </p>
            </div>

            <form method="POST" action="#" onsubmit="return false;">
                @csrf

                {{-- OTP --}}
                <div x-show="mode === 'otp'" x-cloak>
                    <label for="code" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Authentication Code
                    </label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                        maxlength="6" placeholder="000000"
                        class="h-14 w-full rounded-lg border border-gray-300 bg-white px-4 text-center font-mono text-2xl tracking-[0.5em] text-gray-900 placeholder:text-gray-300 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-700" />
                </div>

                {{-- Recovery code --}}
                <div x-show="mode === 'recovery'" x-cloak>
                    <label for="recovery_code" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Recovery Code
                    </label>
                    <input id="recovery_code" name="recovery_code" type="text" autocomplete="off"
                        placeholder="xxxxx-xxxxx"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 font-mono text-sm text-gray-900 placeholder:text-gray-400 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500" />
                </div>

                <button type="submit"
                    class="mt-5 flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
                    <i data-lucide="shield-check" class="h-4 w-4"></i>
                    Verify
                </button>
            </form>

            <div class="mt-5 text-center">
                <button type="button" @click="mode = mode === 'otp' ? 'recovery' : 'otp'"
                    class="text-sm text-brand-500 hover:text-brand-600 dark:text-brand-400">
                    <span x-show="mode === 'otp'" x-cloak>Use a recovery code instead</span>
                    <span x-show="mode === 'recovery'" x-cloak>Use authenticator code instead</span>
                </button>
            </div>

            <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
                Lost access to your device? Contact your administrator.
            </p>
        </div>
    </x-auth-shell>
@endsection
