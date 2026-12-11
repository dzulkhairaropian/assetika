@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell :back="true"
        heading="Enable Two-Factor Authentication"
        subheading="Add an extra layer of security to your account.">

        <div class="space-y-6">
            {{-- Step 1 --}}
            <div>
                <div class="mb-3 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-500 text-xs font-bold text-white">1</span>
                    <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90">Scan the QR code</h2>
                </div>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    Scan this code with your authenticator app (Google Authenticator, Microsoft Authenticator, 1Password).
                </p>

                <div class="flex flex-col items-center gap-4 sm:flex-row">
                    <div class="flex h-40 w-40 shrink-0 items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 text-gray-400 dark:border-gray-700 dark:bg-gray-950/60 dark:text-gray-600">
                        <i data-lucide="qr-code" class="h-16 w-16"></i>
                    </div>

                    <div class="w-full" x-data="{
                        copied: false,
                        secret: 'JBSW Y3DP EHPK 3PXP',
                        copy() {
                            if (!navigator.clipboard) return;
                            navigator.clipboard.writeText(this.secret).then(() => {
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            });
                        }
                    }">
                        <p class="mb-1.5 text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                            Or enter this key manually
                        </p>
                        <div class="flex items-center gap-2">
                            <code class="flex-1 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 font-mono text-sm tracking-widest text-gray-800 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200">
                                JBSW Y3DP EHPK 3PXP
                            </code>
                            <button type="button" @click="copy()"
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-300 text-gray-500 transition-colors hover:bg-gray-50 hover:text-gray-700 dark:border-gray-800 dark:text-gray-400 dark:hover:bg-gray-900">
                                <i data-lucide="copy" class="h-4 w-4" x-show="!copied"></i>
                                <i data-lucide="check" class="h-4 w-4 text-success-500" x-show="copied" x-cloak></i>
                            </button>
                        </div>
                        <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500" x-show="copied" x-cloak>Copied to clipboard</p>
                    </div>
                </div>
            </div>

            {{-- Step 2 --}}
            <div>
                <div class="mb-3 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-500 text-xs font-bold text-white">2</span>
                    <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90">Verify the code</h2>
                </div>

                <form method="POST" action="#" onsubmit="return false;">
                    @csrf
                    <label for="code" class="mb-1.5 block text-xs font-semibold tracking-wider text-gray-600 uppercase dark:text-gray-400">
                        Enter the 6-digit code
                    </label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                        maxlength="6" placeholder="000000"
                        class="h-14 w-full rounded-lg border border-gray-300 bg-white px-4 text-center font-mono text-2xl tracking-[0.5em] text-gray-900 placeholder:text-gray-300 transition-all duration-150 ease-out focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-700" />

                    <button type="submit"
                        class="mt-5 flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
                        <i data-lucide="shield-check" class="h-4 w-4"></i>
                        Enable Two-Factor
                    </button>
                </form>
            </div>
        </div>
    </x-auth-shell>
@endsection
