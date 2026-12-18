@extends('layouts.app', ['title' => 'Import Data'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Import Data" description="Upload a CSV or TXT file and review the rows before importing them." />

        @if(session('warning'))
            <x-ui.alert variant="warning" :message="session('warning')" :auto-close="false" />
        @endif
        @if(session('import_failed_details'))
            <details open class="ui-panel p-4">
                <summary class="cursor-pointer text-theme-sm font-medium text-warning-700 dark:text-warning-400">
                    Skipped or failed rows ({{ count(session('import_failed_details')) }})
                </summary>
                <ul class="ui-muted mt-3 max-h-52 list-disc space-y-1 overflow-y-auto pl-5 wrap-anywhere">
                    @foreach(session('import_failed_details') as $detail)
                        <li>{{ $detail }}</li>
                    @endforeach
                </ul>
            </details>
        @endif

        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_350px] 2xl:grid-cols-[minmax(0,1fr)_400px]"
             x-data="{ type: @js($selected), group: @js($selectedGroup) }">
            <section class="ui-panel" aria-labelledby="upload-heading">
                <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                    <h2 id="upload-heading" class="ui-title">Upload File</h2>
                </div>
                <form action="{{ route('import.preview') }}" method="POST" enctype="multipart/form-data" class="ui-panel-body space-y-5"
                      x-data="{
                          dragging: false, file: null, error: '', busy: false,
                          choose(files) {
                              this.dragging = false
                              this.file = null
                              this.error = ''
                              if (files.length > 1) this.error = 'Choose one file at a time.'
                              else if (files.length && !/\.(csv|txt)$/i.test(files[0].name)) this.error = 'Choose a CSV or TXT file.'
                              else if (files.length && files[0].size > 10485760) this.error = 'Choose a file up to 10 MB.'
                              else if (files.length && !files[0].size) this.error = 'The selected file is empty.'
                              if (this.error || !files.length) {
                                  this.$refs.upload.value = ''
                                  return
                              }
                              this.$refs.upload.files = files
                              this.file = files[0]
                          }
                      }" @pageshow.window="busy = false; choose($refs.upload.files)" @submit="busy = true">
                    @csrf
                    <label class="asset-field">
                        Data Type
                        <select name="type" required class="asset-input" x-model="type" @change="group = $el.selectedOptions[0].parentElement.label">
                            @foreach($groups as $group => $types)
                                <optgroup label="{{ $group }}">
                                    @foreach($types as $type => $label)
                                        <option value="{{ $type }}" @selected($selected === $type)>{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </label>

                    <div>
                        <label class="relative flex min-h-52 cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed p-5 text-center transition-colors focus-within:ring-2 focus-within:ring-brand-500 hover:border-brand-500"
                               :class="dragging ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-gray-300 bg-gray-50 dark:border-gray-700 dark:bg-gray-900'"
                               @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                               @drop.prevent="choose($event.dataTransfer.files)">
                            <input type="file" x-ref="upload" name="file" accept=".csv,.txt" required class="sr-only"
                                   aria-label="Select CSV or TXT file" aria-describedby="file-hint file-error" @change="choose($el.files)">
                            <span class="pointer-events-none mb-3 grid size-14 place-items-center rounded-full bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                <i data-lucide="upload-cloud" class="size-6" aria-hidden="true"></i>
                            </span>
                            <span class="pointer-events-none text-base font-semibold text-gray-800 dark:text-white" x-text="dragging ? 'Drop file here' : 'Drag and drop a file here'">Drag and drop a file here</span>
                            <span id="file-hint" class="ui-muted pointer-events-none mt-1">CSV or TXT, up to 10 MB</span>
                            <span class="asset-link pointer-events-none mt-3 underline underline-offset-4" x-text="file ? 'Change File' : 'Browse Files'">Browse Files</span>
                        </label>
                        <p role="alert" id="file-error" class="mt-2 text-theme-sm text-error-600 empty:hidden dark:text-error-400" x-text="error"></p>
                        <div x-cloak x-show="file" class="mt-3 flex items-center gap-3" aria-live="polite">
                            <i data-lucide="file-spreadsheet" class="size-5 shrink-0 text-brand-500" aria-hidden="true"></i>
                            <div class="min-w-0 grow">
                                <p class="text-theme-sm font-medium wrap-anywhere text-gray-800 dark:text-white" x-text="file?.name"></p>
                                <p class="ui-meta" x-text="file ? Math.ceil(file.size / 1024).toLocaleString() + ' KB' : ''"></p>
                            </div>
                            <button type="button" aria-label="Remove file" class="asset-action w-10 px-0" @click="choose([]); $refs.upload.focus()">
                                <i data-lucide="x" class="size-4" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="ui-meta">Use commas, semicolons or tabs to separate columns.</p>
                        <x-ui.button type="submit" class="max-sm:w-full" x-bind:disabled="busy || !file" x-bind:aria-busy="busy">
                            <i data-lucide="eye" class="size-4" aria-hidden="true"></i>
                            <span x-text="busy ? 'Reading file…' : 'Preview Import'">Preview Import</span>
                        </x-ui.button>
                    </div>
                </form>
            </section>

            <aside class="ui-panel p-5" aria-labelledby="templates-heading">
                <h2 class="ui-title" id="templates-heading">CSV Templates</h2>
                <p class="ui-muted mt-1">Keep the column headers and replace the sample rows with your data.</p>
                <div role="group" aria-label="Template group" class="mt-4 flex rounded-lg bg-gray-100 p-1 dark:bg-gray-900">
                    @foreach(array_keys($groups) as $group)
                        <button type="button" class="min-h-10 flex-1 rounded-md px-2 text-theme-sm font-medium text-gray-600 focus-visible:outline-brand-500 dark:text-gray-400"
                                @click="group = @js($group)" :aria-pressed="group === @js($group)"
                                :class="group === @js($group) && 'bg-white text-gray-900! shadow-theme-xs dark:bg-gray-800 dark:text-white!'">{{ $group }}</button>
                    @endforeach
                </div>
                @foreach($groups as $group => $types)
                    <ul x-cloak x-show="group === @js($group)" class="mt-3 space-y-1">
                        @foreach($types as $type => $label)
                            <li>
                                <a href="{{ route('import.template', $type) }}" aria-label="Download {{ $label }} CSV template"
                                   class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-theme-sm font-medium transition-colors hover:bg-gray-50 hover:text-brand-600 dark:hover:bg-gray-800 dark:hover:text-brand-400"
                                   :class="type === '{{ $type }}' ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'text-gray-700 dark:text-gray-300'">
                                    <i data-lucide="file-spreadsheet" class="size-4.5 shrink-0" aria-hidden="true"></i>
                                    <span class="grow">{{ $label }}</span>
                                    <i data-lucide="download" class="size-4 shrink-0" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </aside>
        </div>
    </div>
@endsection
