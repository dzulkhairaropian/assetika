@php
    $previous = $errors->any() ? Arr::only(session()->getOldInput(), ['editor', 'company_id', 'name', 'site', 'address']) : [];
    $defaultCompany = $companies->count() === 1 ? $companies->first()->id : request()->integer('company_id', 0);
@endphp

<div x-data="{
        previous: @js($previous), record: {}, mode: 'create', company: '', name: '', site: '', address: '', restored: false,
        invalid: @js($errors->keys()),
        hasError(field) { return this.restored && this.invalid.includes(field) },
        titles: { create: 'Add Customer', rename: 'Rename Customer', add: 'Add Site', edit: 'Edit Site' },
        actions: { create: 'Save Customer & Site', rename: 'Save Changes', add: 'Save Site', edit: 'Update Site' },
        loadRecord(record, previous = null) {
            this.record = record;
            this.mode = record.editor.split('-')[0];
            this.restored = !!previous;
            this.company = previous ? previous.company_id : @js($defaultCompany ?: '');
            this.name = previous ? previous.name : (record.customer || '');
            this.site = previous ? previous.site : (record.site || '');
            this.address = previous ? previous.address : (record.address || '');
        }
    }">
    <x-ui.modal class="max-w-lg" label="Customer and site details" aria-labelledby="customer-editor-title"
        x-on:customer-editor.window="loadRecord($event.detail); open = true; $nextTick(() => $el.querySelector('select:enabled:invalid, input:enabled:not([type=hidden])')?.focus())"
        x-init="$nextTick(() => {
            if (!previous.editor) return;
            const button = Array.from(document.querySelectorAll('[data-editor]')).find(item => item.dataset.editor === previous.editor);
            if (button) {
                loadRecord(button.dataset, previous);
                open = true;
                requestAnimationFrame(() => $el.querySelector('[aria-invalid=true]')?.focus());
            }
        })">
        <form method="POST" :action="record.url" class="p-5 sm:p-7">
            @csrf
            <input type="hidden" name="editor" :value="record.editor">
            <input type="hidden" name="_method" value="PATCH" :disabled="mode !== 'rename' && mode !== 'edit'">
            @if($asset)<input type="hidden" name="asset_id" value="{{ $asset->id }}">@endif
            <header class="mb-5 pr-11">
                <h2 class="ui-title" id="customer-editor-title" x-text="titles[mode]"></h2>
                <p class="ui-muted mt-1 wrap-anywhere" x-text="mode === 'create' ? 'Add a customer and its first site.' : record.customer"></p>
            </header>

            <div class="space-y-4">
                <div x-show="mode === 'create'">
                    <x-ui.input type="select" name="company_id" id="editor-company"
                                x-bind:aria-invalid="hasError('company_id')" x-bind:aria-describedby="hasError('company_id') ? 'error-company_id' : null" label="Operating company"
                                x-model="company" x-bind:disabled="mode !== 'create'" required>
                        <option value="" disabled>Select a company</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </x-ui.input>
                    @error('company_id')
                        <p id="error-company_id" x-show="restored" class="mt-1.5 text-theme-xs text-error-700 dark:text-error-300">{{ $message }}</p>
                    @enderror
                </div>
                <div x-show="mode === 'create' || mode === 'rename'">
                    <x-ui.input name="name" id="editor-name"
                                x-bind:aria-invalid="hasError('name')" x-bind:aria-describedby="hasError('name') ? 'error-name' : null" label="Customer name" maxlength="150" required
                                x-model="name" x-bind:disabled="mode === 'edit' || mode === 'add'" />
                    @error('name')
                        <p id="error-name" x-show="restored" class="mt-1.5 text-theme-xs text-error-700 dark:text-error-300">{{ $message }}</p>
                    @enderror
                </div>
                @include('pages.master.customers.site-fields')
            </div>

            <footer class="mt-6 flex flex-wrap justify-end gap-3">
                <x-ui.button variant="outline" x-on:click="open = false">Cancel</x-ui.button>
                <x-ui.button type="submit"><span x-text="actions[mode]"></span></x-ui.button>
            </footer>
        </form>
    </x-ui.modal>
</div>
