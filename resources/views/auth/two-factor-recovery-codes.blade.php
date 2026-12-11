@extends('layouts.fullscreen-layout')

@section('content')
    <x-auth-shell
        heading="Recovery Codes"
        subheading="Keep these codes somewhere safe.">

        <div class="mb-5 flex items-start gap-3 rounded-xl border border-warning-500/30 bg-warning-500/10 p-4">
            <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-warning-500"></i>
            <p class="text-sm text-gray-700 dark:text-gray-300">
                Each code can be used <span class="font-semibold">once</span> to sign in if you lose access to your
                authenticator app. Store them in a password manager or a safe place. They will not be shown again.
            </p>
        </div>

        <div x-data="{
            codes: [
                '8F2K-9Q1L', 'A7RD-2W8M', 'C4NV-6B3X', 'E9TP-1Z5H',
                'G2LY-7K4R', 'J6WS-3D8P', 'M1QF-5T9V', 'N3BX-4C7Y',
            ],
            copied: false,
            copyAll() {
                if (!navigator.clipboard) return;
                navigator.clipboard.writeText(this.codes.join('\n')).then(() => {
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                });
            },
            download() {
                const blob = new Blob([this.codes.join('\n')], { type: 'text/plain' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'assetika-recovery-codes.txt';
                a.click();
                URL.revokeObjectURL(url);
            }
        }">
            <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-950/60">
                <template x-for="code in codes" :key="code">
                    <code class="rounded-lg bg-white px-3 py-2.5 text-center font-mono text-sm tracking-widest text-gray-800 shadow-sm dark:bg-gray-900 dark:text-gray-200" x-text="code"></code>
                </template>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3">
                <button type="button" @click="copyAll()"
                    class="flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-900">
                    <i data-lucide="copy" class="h-4 w-4" x-show="!copied"></i>
                    <i data-lucide="check" class="h-4 w-4 text-success-500" x-show="copied" x-cloak></i>
                    <span x-text="copied ? 'Copied' : 'Copy all'"></span>
                </button>
                <button type="button" @click="download()"
                    class="flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-900">
                    <i data-lucide="download" class="h-4 w-4"></i>
                    Download
                </button>
            </div>
        </div>

        <a href="{{ route('dashboard') }}"
            class="mt-5 flex w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-150 ease-out hover:bg-brand-600 focus:ring-4 focus:ring-brand-500/20 focus:outline-none active:scale-[0.98]">
            <i data-lucide="check" class="h-4 w-4"></i>
            I've saved my codes
        </a>
    </x-auth-shell>
@endsection
