@extends('layouts.app', ['title' => 'Import Preview'])

@section('content')
    @php
        $returnUrl = route('import.index', ['type' => $type]);
    @endphp

    <div class="min-w-0 space-y-4">
        <x-assets.page-header heading="Import Preview" description="Review the column names and values before confirming the import."
                              :items="[['label' => 'Import Data', 'url' => $returnUrl]]" />

        @if(count($ignored) === count($header))
            <x-ui.alert variant="error" :auto-close="false" message="No column names match this data type. Choose the correct template and upload the file again." />
        @elseif(! $canImport)
            <x-ui.alert variant="error" :auto-close="false" message="Each column needs a unique field name. Rename blank or duplicate headers and upload the file again." />
        @elseif($unevenRows)
            <x-ui.alert variant="warning" :auto-close="false"
                        :message="number_format($unevenRows).' '.Str::plural('row', $unevenRows).' with a different column count. Missing values are left blank and extra values are ignored. Check the file before continuing.'" />
        @endif

        @if($canImport && $ignored)
            <p class="ui-muted flex items-start gap-2">
                <i data-lucide="info" class="mt-0.5 size-4 shrink-0" aria-hidden="true"></i>
                <span class="min-w-0 wrap-anywhere">These columns will be skipped &mdash; <strong class="font-medium">{{ implode(', ', $ignored) }}</strong>.</span>
            </p>
        @endif
        @if($type === 'components')
            <p class="ui-muted">Use one row per serial number. For a batch of identical parts, leave the serial number blank.</p>
        @elseif($type === 'users')
            <p class="ui-muted">New accounts without a password receive a random password. Users can set their own through password reset.</p>
        @endif

        <section class="ui-panel overflow-hidden" aria-labelledby="preview-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-5 dark:border-gray-800">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <i data-lucide="file-spreadsheet" class="size-5" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0">
                        <h2 id="preview-heading" class="ui-title">{{ $label }}</h2>
                        <p class="ui-muted wrap-anywhere">{{ $fileName }}</p>
                    </div>
                </div>
                <p class="ui-muted">
                    Showing {{ number_format(count($preview)) }} of {{ number_format($totalRows) }} {{ Str::plural('row', $totalRows) }}
                    <span aria-hidden="true" class="mx-1">&middot;</span>
                    {{ count($header) }} {{ Str::plural('column', count($header)) }}
                </p>
            </div>

            @if($preview)
                <div x-data="{ scrollable: false }" x-init="$nextTick(() => scrollable = $refs.rows.scrollWidth > $refs.rows.clientWidth)" @resize.window.debounce="scrollable = $refs.rows.scrollWidth > $refs.rows.clientWidth">
                    <p x-cloak x-show="scrollable" class="ui-meta flex items-center gap-2 border-b border-gray-100 px-5 py-2 dark:border-gray-800">
                        <i data-lucide="move-horizontal" class="size-4" aria-hidden="true"></i> Scroll sideways to see more columns.
                    </p>
                    <div x-ref="rows" role="region" aria-label="Uploaded rows" tabindex="0" class="max-h-[58vh] overflow-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-500">
                        <table class="w-full text-left text-theme-sm text-gray-700 dark:text-gray-300">
                            <thead class="sticky top-0 z-10 bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th scope="col" class="sticky left-0 bg-inherit px-4 py-3 font-medium">#</th>
                                    @foreach($header as $column)
                                        <th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">
                                            {{ filled($column) ? $column : 'Column '.$loop->iteration }}
                                            @if(array_key_exists($loop->index, $ignored))
                                                <span class="ui-meta ml-1">(skipped)</span>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($preview as $row)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.03]">
                                        <th scope="row" class="sticky left-0 bg-white px-4 py-3 font-medium text-gray-500 tabular-nums dark:bg-gray-900 dark:text-gray-400">{{ $loop->iteration }}</th>
                                        @foreach($fields as $i => $key)
                                            @php $cell = $row[$i] ?? null; @endphp
                                            <td class="px-4 py-3">
                                                @if(blank($cell))
                                                    <span class="text-gray-400">&mdash;</span>
                                                @elseif(in_array($key, ['password', 'password_confirmation', 'user_password'], true))
                                                    <span aria-label="Hidden password">••••••••</span>
                                                @elseif(in_array($key, ['product_key', 'license_windows', 'license_office'], true))
                                                    <x-product-key :value="$cell" />
                                                @else
                                                    <div class="w-max max-w-64 wrap-anywhere whitespace-pre-line">{{ $cell }}</div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <form action="{{ route('import.process') }}" method="POST" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false"
                      class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 p-5 dark:border-gray-800">
                    @csrf
                    <input type="hidden" name="preview_id" value="{{ $previewId }}">
                    @if($canImport && $totalRows > count($preview))
                        <p class="ui-muted mr-auto">Only the first {{ count($preview) }} rows are shown. All {{ number_format($totalRows) }} rows will be processed.</p>
                    @endif
                    <x-ui.button variant="outline" :href="$returnUrl" class="max-sm:grow">Cancel</x-ui.button>
                    @if($canImport)
                        <x-ui.button type="submit" x-bind:disabled="busy" x-bind:aria-busy="busy" class="max-sm:grow">
                            <i data-lucide="check" class="size-4" aria-hidden="true"></i>
                            <span x-show="!busy">Import {{ number_format($totalRows) }} {{ Str::plural('Row', $totalRows) }}</span>
                            <span x-cloak x-show="busy">Importing…</span>
                        </x-ui.button>
                    @endif
                </form>
            @else
                <x-empty-state :filterable="false" title="No rows to preview"
                               description="Add at least one data row below the header, then upload the file again."
                               action-label="Choose Another File" :action-href="$returnUrl" />
            @endif
        </section>
    </div>
@endsection
