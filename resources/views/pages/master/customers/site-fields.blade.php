<div x-show="mode !== 'rename'">
    <x-ui.input name="site" id="editor-site"
                x-bind:aria-invalid="hasError('site')" x-bind:aria-describedby="hasError('site') ? 'error-site' : null" label="Site name" maxlength="150" required
                x-model="site" x-bind:disabled="mode === 'rename'" />
    @error('site')
        <p id="error-site" x-show="restored" class="mt-1.5 text-theme-xs text-error-700 dark:text-error-300">{{ $message }}</p>
    @enderror
</div>
<div x-show="mode !== 'rename'">
    <label for="editor-address" class="ui-label">Site address</label>
    <textarea id="editor-address"
              x-bind:aria-invalid="hasError('address')" x-bind:aria-describedby="hasError('address') ? 'error-address' : null" name="address" class="ui-input h-auto min-h-24 resize-y" rows="3"
              maxlength="300" required x-model="address" :disabled="mode === 'rename'"></textarea>
    @error('address')
        <p id="error-address" x-show="restored" class="mt-1.5 text-theme-xs text-error-700 dark:text-error-300">{{ $message }}</p>
    @enderror
</div>
