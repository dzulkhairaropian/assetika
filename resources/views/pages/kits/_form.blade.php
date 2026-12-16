<form action="{{ $editing ? route('kits.update', $kit) : route('kits.store') }}" method="POST"
      class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_360px]"
      x-data="{
          rows: @js($rows), options: @js($options), group: 'assets', search: '', choice: '',
          get matches() {
              const selected = new Set(this.rows[this.group].map(row => String(row.id)));
              const term = this.search.trim().toLowerCase();
              return Object.entries(this.options[this.group])
                  .filter(([id, text]) => !selected.has(id) && text.toLowerCase().includes(term))
                  .sort((a, b) => a[1].localeCompare(b[1]));
          },
          addItem() {
              if (!this.choice || this.rows[this.group].some(row => row.id == this.choice)) return;
              this.rows[this.group].push({ id: Number(this.choice), qty: 1 });
              this.choice = this.search = '';
          },
          total(key) {
              return this.rows[key].reduce((sum, row) => sum + Number(row.qty || 0), 0);
          }
      }">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="min-w-0 space-y-4">
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3 p-4">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Kit Details</h2>
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                <span>Kit Name <span class="text-red-600">*</span></span>
                <input class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white" name="name" value="{{ old('name', $kit->name) }}" required maxlength="255" placeholder="e.g. Sales onboarding">
            </label>
            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                <span>Description</span>
                <textarea name="description" rows="2" class="py-2 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white" placeholder="Who this kit is for and how it is used">{{ old('description', $kit->description) }}</textarea>
            </label>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 text-xs text-gray-700 dark:text-gray-300">
            <div class="space-y-3 p-4">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Kit Contents</h2>
                <div class="grid items-end gap-2 sm:grid-cols-[10rem_1fr]">
                    <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                        <span>Type</span>
                        <select x-model="group" @change="search = choice = ''" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                            @foreach(\App\Models\Kit::GROUPS as $key => $caption)
                                <option value="{{ $key }}">{{ $caption }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                        <span>Search Inventory</span>
                        <input type="search" placeholder="Filter by tag or name" x-model="search" @input="choice = ''" @keydown.enter.prevent="$refs.picker.focus()" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                    </label>
                    <select x-ref="picker" x-model="choice" aria-label="Inventory item" class="min-w-0 sm:col-span-2 h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                        <option value="" x-text="matches.length ? 'Select an item (' + matches.length + ' found)' : 'No matching items'"></option>
                        <template x-for="[id, text] in matches.slice(0, 50)" :key="group + id">
                            <option :value="id" x-text="text"></option>
                        </template>
                    </select>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-gray-500 dark:text-gray-400">
                        <span x-show="matches.length > 50" x-cloak>Showing 50 matches. Refine your search.</span>
                        <span x-show="matches.length <= 50">Choose one asset or component per tag. Adjust seats and supplies below.</span>
                    </p>
                    <button type="button" @click="addItem()" :disabled="!choice" class="shrink-0 disabled:opacity-50 inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="plus" class="size-3.5"></i>Add Item</button>
                </div>
            </div>
            <p x-show="!Object.values(rows).some(list => list.length)" x-cloak class="border-t border-gray-100 p-4 text-center dark:border-gray-800">This kit is empty.</p>
            @foreach(\App\Models\Kit::GROUPS as $key => $caption)
                <template x-for="(row, index) in rows.{{ $key }}" :key="row.id">
                    <div class="flex items-center gap-3 border-t border-gray-100 px-4 py-2 dark:border-gray-800">
                        <input type="hidden" :name="'{{ $key }}[' + index + '][id]'" :value="row.id">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium break-words text-gray-900 dark:text-white" x-text="options.{{ $key }}[row.id]"></p>
                            <span class="text-gray-500 dark:text-gray-400">{{ $caption }}</span>
                        </div>
                        <label class="flex items-center gap-2">
                            {{ $key === 'licenses' ? 'Seats' : 'Qty' }}
                            <input type="number" :name="'{{ $key }}[' + index + '][qty]'" x-model.number="row.qty" min="1" required
                                   @if(in_array($key, ['assets', 'components'])) readonly max="1" @endif
                                   class="h-9 w-20 rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white read-only:border-transparent read-only:bg-transparent">
                        </label>
                        <button type="button" @click="rows.{{ $key }}.splice(index, 1)" :aria-label="'Remove ' + options.{{ $key }}[row.id]" class="min-h-9 text-red-700 hover:underline dark:text-red-400">Remove</button>
                    </div>
                </template>
            @endforeach
            <input type="hidden" name="replace_items" :value="1">
        </section>
    </div>

    <aside class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3 p-4 xl:sticky xl:top-24">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Kit Summary</h2>
        <dl class="space-y-2 text-xs text-gray-600 dark:text-gray-300" aria-live="polite">
            @foreach(\App\Models\Kit::GROUPS as $key => $caption)
                <div class="flex justify-between gap-2">
                    <dt>{{ $key === 'licenses' ? 'License seats' : $caption }}</dt>
                    <dd class="font-semibold tabular-nums" x-text="total('{{ $key }}')"></dd>
                </div>
            @endforeach
        </dl>
        <p x-show="rows.components.length && !rows.assets.length" x-cloak class="text-xs text-amber-800 dark:text-amber-300">Add a host asset before checking out components.</p>
        <div class="grid gap-2 border-t border-gray-100 pt-3 dark:border-gray-800">
            <button type="submit" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="save" class="size-3.5"></i>{{ $editing ? 'Update Kit' : 'Save Kit' }}</button>
            @unless($editing)
                <button type="submit" name="create_another" value="1" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Save &amp; Add Another</button>
            @endunless
            <a href="{{ $editing ? route('kits.show', $kit) : route('kits.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</a>
        </div>
    </aside>
</form>
