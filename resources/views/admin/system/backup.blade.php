<x-app-layout title="Backup">
    <div class="space-y-4">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-title-sm font-bold text-gray-800 dark:text-white/90">Backup</h2>
        </div>

        @if(session('success'))
            <div class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-700 dark:bg-error-500/10 dark:text-error-400">{{ session('error') }}</div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm text-gray-600 dark:text-gray-400">Trigger system database and asset backup.</p>
            <form method="POST" action="{{ route('backups.create') }}" class="mt-5">
                @csrf
                <button type="submit" class="asset-primary">Run Backup</button>
            </form>
        </div>
    </div>
</x-app-layout>
