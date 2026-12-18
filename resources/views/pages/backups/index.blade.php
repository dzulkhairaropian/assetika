@extends('layouts.app', ['title' => 'Backup Management'])

@section('content')
    <div class="space-y-4" x-data="{ deleting: null }">
        <x-assets.page-header heading="Backup Management" description="Create database or full backups, manage schedules and download saved archives." />
        @if(session('warning'))
            <x-ui.alert variant="warning" :message="session('warning')" :auto-close="false" />
        @endif

        <div class="grid min-w-0 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px] 2xl:grid-cols-[minmax(0,1fr)_352px]">
            <div class="min-w-0 space-y-4">
                <section class="ui-panel ui-panel-body" aria-labelledby="manual-heading"
                         x-data="{ running: '' }" @pageshow.window="running = ''">
                    <h2 id="manual-heading" class="ui-title">Create Backup</h2>
                    <p class="ui-muted mt-1">A full backup includes application files and may take several minutes.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach(['db' => ['database', 'Database Only'], 'full' => ['archive', 'Application & Database']] as $type => [$icon, $label])
                            <form method="POST" action="{{ route('backups.create') }}" class="max-sm:w-full"
                                  @submit="if (running) $event.preventDefault(); else running = '{{ $type }}'">
                                @csrf
                                <input type="hidden" name="type" value="{{ $type }}">
                                <x-ui.button type="submit" :variant="$type === 'db' ? 'primary' : 'outline'" class="max-sm:w-full"
                                             x-bind:disabled="!!running" x-bind:aria-busy="running === '{{ $type }}'">
                                    <i data-lucide="{{ $icon }}" class="size-4" aria-hidden="true"></i>
                                    <span x-text="running === '{{ $type }}' ? 'Creating backup…' : @js($label)">{{ $label }}</span>
                                </x-ui.button>
                            </form>
                        @endforeach
                    </div>
                </section>

                <section class="asset-surface" aria-labelledby="history-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div class="flex items-center gap-2">
                            <h2 id="history-heading" class="ui-title">Backup History</h2>
                            <x-ui.badge size="sm" color="secondary">{{ number_format($fileCount) }}</x-ui.badge>
                        </div>
                        <form action="{{ route('backups.index') }}" role="search" method="GET" class="flex min-w-0 items-center gap-2 max-sm:w-full">
                            <input type="hidden" name="per_page" value="{{ $backups->perPage() }}">
                            <label class="relative min-w-0 grow sm:w-48">
                                <span class="sr-only">Search backup files</span>
                                <i data-lucide="search" class="pointer-events-none absolute top-3 left-3 size-4 text-gray-400" aria-hidden="true"></i>
                                <input type="search" name="search" value="{{ $search }}" placeholder="Search files..." class="asset-input pl-9">
                            </label>
                            <button type="submit" class="asset-action">Search</button>
                            @if($search !== '')
                                <a href="{{ route('backups.index', ['per_page' => $backups->perPage()]) }}" class="asset-link">Clear</a>
                            @endif
                        </form>
                    </div>
                    <div class="lg:overflow-x-auto">
                        <table class="asset-grid ui-table">
                            <caption class="sr-only">Backup archives, newest first</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="lg:pl-4!">File Name</th>
                                    <th scope="col">Size</th>
                                    <th scope="col">Last Modified</th>
                                    <th scope="col" class="asset-controls lg:pr-4!">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($backups as $backup)
                                    <tr>
                                        <td class="asset-identity lg:pl-4!">
                                            <div class="flex items-center gap-2.5">
                                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                                    <i data-lucide="file-archive" class="size-5" aria-hidden="true"></i>
                                                </span>
                                                <span class="min-w-0 font-medium wrap-anywhere text-gray-900 dark:text-white">{{ $backup['name'] }}</span>
                                            </div>
                                        </td>
                                        <td data-label="Size" class="tabular-nums lg:whitespace-nowrap">{{ $backup['size'] }}</td>
                                        <td data-label="Last modified" class="tabular-nums lg:whitespace-nowrap">
                                            <time datetime="{{ $backup['date']->toIso8601String() }}">
                                                {{ $backup['date']->format('d M Y') }}
                                                <span class="ui-meta block">{{ $backup['date']->format('H:i:s') }}</span>
                                            </time>
                                        </td>
                                        <td class="asset-controls lg:pr-4!">
                                            <div class="flex items-center justify-end gap-2 lg:flex-nowrap!">
                                                <a href="{{ route('backups.download', $backup['name']) }}" class="asset-action max-lg:grow"
                                                   aria-label="Download {{ $backup['name'] }}">
                                                    <i data-lucide="download" class="size-4" aria-hidden="true"></i> Download
                                                </a>
                                                <button type="button" aria-haspopup="dialog" aria-label="Delete {{ $backup['name'] }}"
                                                        data-file="{{ $backup['name'] }}" data-url="{{ route('backups.destroy', $backup['name']) }}"
                                                        @click="deleting = $el.dataset; $dispatch('delete-backup')"
                                                        class="asset-action w-10 px-0 text-error-700 hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/10">
                                                    <i data-lucide="trash-2" class="size-4" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <x-empty-state columns="4" variant="activity" title="No backups yet"
                                        description="Create a backup above to save your first archive." />
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <x-common.table-pagination :paginator="$backups" />
                </section>
            </div>

            <form method="POST" action="{{ route('backups.settings') }}" class="ui-panel divide-y divide-gray-100 dark:divide-gray-800">
                @csrf
                <div class="p-5">
                    <h2 class="ui-title">Backup Schedules</h2>
                    <p class="ui-muted mt-1">Time zone · {{ config('app.timezone') }}</p>
                </div>
                @foreach(['db' => 'Database Only', 'full' => 'Application & Database'] as $type => $title)
                    @php
                        $enabled = $type.'_backup_enabled';
                        $frequency = $type.'_backup_frequency';
                        $time = $type.'_backup_time';
                        $checked = session()->hasOldInput($frequency) ? old($enabled) : ($settings[$enabled] ?? false);
                    @endphp
                    <fieldset class="min-w-0 space-y-4 p-5">
                        <legend class="sr-only">{{ $title }}</legend>
                        <label class="flex cursor-pointer items-center justify-between gap-2 text-theme-sm font-semibold text-gray-900 dark:text-white">
                            {{ $title }}
                            <input type="checkbox" role="switch" name="{{ $enabled }}" value="1" @checked($checked) class="peer sr-only">
                            <span aria-hidden="true" class="flex h-6 w-11 shrink-0 items-center rounded-full bg-gray-300 p-0.5 peer-checked:justify-end peer-checked:bg-brand-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 peer-focus-visible:ring-offset-2 dark:bg-gray-700 dark:peer-checked:bg-brand-500 dark:ring-offset-gray-900">
                                <span class="size-5 rounded-full bg-white shadow-theme-xs"></span>
                            </span>
                        </label>
                        <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-3">
                            <label class="asset-field">
                                Frequency
                                <select name="{{ $frequency }}" class="asset-input" required>
                                    @foreach(['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'] as $key => $label)
                                        <option value="{{ $key }}" @selected(old($frequency, $settings[$frequency]) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="asset-field">
                                Run time
                                <input type="time" class="asset-input min-w-0" name="{{ $time }}" required value="{{ old($time, $settings[$time]) }}">
                            </label>
                        </div>
                    </fieldset>
                @endforeach
                <div class="space-y-4 p-5">
                    <p class="ui-meta">Weekly backups run on Monday. Monthly backups run on the first day of the month.</p>
                    <x-ui.button type="submit" class="w-full">
                        <i data-lucide="save" class="size-4" aria-hidden="true"></i> Save Schedule
                    </x-ui.button>
                </div>
            </form>
        </div>

        <x-ui.modal label="Delete backup" @delete-backup.window="open = true" class="max-w-md">
            <form method="POST" :action="deleting?.url" class="space-y-4 p-5 sm:p-6">
                @csrf
                @method('DELETE')
                <h2 class="ui-title pr-12">Delete backup?</h2>
                <p class="ui-muted wrap-anywhere">This will permanently delete <strong class="font-medium text-gray-900 dark:text-white" x-text="deleting?.file"></strong>.</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button variant="outline" @click="open = false">Cancel</x-ui.button>
                    <x-ui.button variant="danger" type="submit">Delete Backup</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
