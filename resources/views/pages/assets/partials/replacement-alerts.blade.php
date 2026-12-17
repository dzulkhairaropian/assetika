@php
    $selected = $categories->firstWhere('id', old('category_id', request('category_id')));
    $fieldClass = 'asset-input mt-1 disabled:opacity-60';
@endphp
<form id="replacement-alerts" action="{{ route('assets.replacements.alerts') }}" method="POST"
      x-show="alertsOpen" x-cloak
      x-data="{
          category: @js((string) $selected?->id),
          years: @js(old('useful_life_years', $selected?->useful_life_years)),
          months: @js(old('replacement_notice_months', $selected?->replacement_notice_months))
      }"
      class="mx-4 mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-700 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
    @csrf
    @method('PATCH')
    <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(200px,1fr)_180px_180px_auto]">
        <label class="font-medium">IT asset category
            <select name="category_id" required x-model="category" class="{{ $fieldClass }}"
                    @change="years = $el.selectedOptions[0].dataset.years; months = $el.selectedOptions[0].dataset.months">
                <option value="" disabled>Select a category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" data-years="{{ $category->useful_life_years }}" data-months="{{ $category->replacement_notice_months }}">
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="font-medium">Target age (years)
            <input type="number" name="useful_life_years" required min="1" max="30" x-model.number="years"
                   :disabled="!category" class="{{ $fieldClass }}">
        </label>
        <label class="font-medium">Notify before (months)
            <input type="number" name="replacement_notice_months" required min="1" max="12" x-model.number="months"
                   :disabled="!category" class="{{ $fieldClass }}">
        </label>
        <div class="flex items-center gap-2">
            <button type="submit" :disabled="!category" class="asset-primary disabled:opacity-50">Save alerts</button>
            <button type="button" @click="alertsOpen = false; $refs.alertToggle.focus()" class="asset-action">Close</button>
        </div>
    </div>
    <p class="mt-2 text-gray-600 dark:text-gray-400">
        Saving changes the useful life for this category across all companies.
        <span x-show="years >= 1 && years <= 30 && months >= 1 && months <= 12" aria-live="polite">
            Due Soon starts at <strong x-text="Math.floor((years * 12 - months) / 12) + 'y ' + ((years * 12 - months) % 12) + 'm'"></strong>.
        </span>
        Age uses the release date, then the purchase date, then the date added.
    </p>
</form>
