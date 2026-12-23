@php
    $order = array_flip(['view', 'create', 'edit', 'delete']);
    $groups = $permissions->groupBy(fn ($permission) => Str::before($permission->name, '.'))
        ->map(fn ($group) => $group->sortBy(fn ($permission) => $order[Str::after($permission->name, '.')] ?? count($order)));
    $ids = $permissions->pluck('id')->map(fn ($id) => (string) $id)->all();
    $selected = collect(session()->hasOldInput() ? old('permissions', []) : ($rolePermissions ?? []))
        ->map(fn ($id) => (string) $id)->intersect($ids)->unique()->values();
    $modules = $groups->map(fn ($items, $key) => [
        'label' => \App\Helpers\AccessLabel::format($key),
        'ids' => $items->pluck('id')->map(fn ($id) => (string) $id)->all(),
    ])->values();
@endphp
<div class="space-y-4">
    <x-assets.page-header :heading="$role ? 'Edit Role' : 'Add Role'"
        :description="$role ? 'Review permissions for '.$role->name.' before applying changes to its members.' : 'Choose a name and the permissions this role grants.'"
        :items="[['label' => 'Roles', 'url' => route('roles.index')]]">
        <a class="asset-link inline-flex items-center gap-1.5" href="{{ route('roles.index') }}"><i data-lucide="arrow-left" class="size-4" aria-hidden="true"></i>Back to Roles</a>
    </x-assets.page-header>
    <form action="{{ $role ? route('roles.update', $role) : route('roles.store') }}" method="POST" class="asset-form"
          x-data="{
              query: '', selected: @js($selected), modules: @js($modules),
              matches(module) { return module.label.toLowerCase().includes(this.query.trim().toLowerCase().replace(/[-_]/g, ' ')) },
              count(ids) { return ids.filter(id => this.selected.includes(id)).length },
              toggle(ids) {
                  this.selected = this.count(ids) === ids.length
                      ? this.selected.filter(id => !ids.includes(id))
                      : [...new Set([...this.selected, ...ids])]
              },
              get visibleIds() { return this.modules.filter(module => this.matches(module)).flatMap(module => module.ids) },
              get grantedModules() { return this.modules.filter(module => this.count(module.ids) > 0).length }
          }">
        @csrf
        @if($role)
            @method('PUT')
        @endif
        <div class="min-w-0 space-y-4">
            <section class="asset-panel">
                <h2 class="asset-heading"><i data-lucide="shield" aria-hidden="true"></i>Role details</h2>
                <x-assets.entry-field name="name" label="Role Name" required>
                    <input name="name" id="name" class="asset-input" value="{{ old('name', $role?->name) }}" required maxlength="255" placeholder="e.g. Asset Auditor">
                </x-assets.entry-field>
            </section>

            <section class="asset-surface">
                <div class="space-y-3 p-4">
                    <h2 class="asset-heading"><i data-lucide="list-checks" aria-hidden="true"></i>Module permissions</h2>
                    @if($permissions->isNotEmpty())
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="relative min-w-0 grow basis-44 sm:max-w-xs">
                                <span class="sr-only">Find a module</span>
                                <i data-lucide="search" aria-hidden="true" class="pointer-events-none absolute top-3 left-3 size-4 text-gray-400"></i>
                                <input type="search" class="asset-input pl-9" placeholder="Find a module" x-model="query" @keydown.enter.prevent>
                            </label>
                            <button type="button" class="asset-action" @click="toggle(visibleIds)" :disabled="!visibleIds.length"
                                    x-text="(visibleIds.length && count(visibleIds) === visibleIds.length ? 'Deselect ' : 'Select ') + (query.trim() ? 'matching' : 'all')">Select all</button>
                        </div>
                        <p class="ui-meta">Select a module to toggle all its permissions, or choose individual actions.</p>
                    @endif
                </div>
                @error('permissions')<p class="px-4 pb-3 text-xs text-error-700 dark:text-error-400" role="alert">{{ $message }}</p>@enderror
                @forelse($groups as $key => $items)
                    <fieldset class="min-w-0 border-t border-gray-100 px-4 py-2 dark:border-gray-800"
                              x-data="{ module: modules[{{ $loop->index }}] }" x-show="matches(module)">
                        <legend class="sr-only">{{ \App\Helpers\AccessLabel::format($key) }}</legend>
                        <div class="grid items-start gap-1 md:grid-cols-[11rem_minmax(0,1fr)] md:gap-4">
                            <label class="flex min-h-10 cursor-pointer items-center gap-2 text-theme-sm font-semibold wrap-anywhere">
                                <input type="checkbox" class="asset-select shrink-0" :checked="count(module.ids) === module.ids.length"
                                       x-effect="$el.indeterminate = count(module.ids) > 0 && count(module.ids) < module.ids.length"
                                       @change="toggle(module.ids)" aria-label="All {{ \App\Helpers\AccessLabel::format($key) }} permissions">
                                {{ \App\Helpers\AccessLabel::format($key) }}
                                <span class="ui-meta shrink-0 tabular-nums" x-text="count(module.ids) + '/{{ $items->count() }}'"></span>
                            </label>
                            <div class="grid grid-cols-2 gap-x-2 sm:grid-cols-4 md:grid-cols-3 xl:grid-cols-4">
                                @foreach($items as $permission)
                                    <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-lg px-1.5 text-xs wrap-anywhere hover:bg-gray-50 has-checked:text-brand-700 dark:hover:bg-white/5 dark:has-checked:text-brand-300"
                                           title="{{ $permission->name }}">
                                        <input type="checkbox" class="asset-select shrink-0" name="permissions[]" value="{{ $permission->id }}"
                                               x-model="selected" @checked($selected->contains($permission->id))>
                                        {{ \App\Helpers\AccessLabel::format(Str::after($permission->name, '.')) }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </fieldset>
                @empty
                    <p class="ui-muted px-4 pb-4">No permissions are available.</p>
                @endforelse
                <div x-show="modules.length && !visibleIds.length" x-cloak class="border-t border-gray-100 px-4 py-8 text-center dark:border-gray-800">
                    <p class="ui-muted">No modules match your search.</p>
                    <button type="button" class="asset-link mt-2 min-h-10" @click="query = ''">Clear search</button>
                </div>
            </section>
        </div>

        <aside class="asset-panel lg:sticky lg:top-24">
            <h2 class="asset-heading"><i data-lucide="shield-check" aria-hidden="true"></i>Access summary</h2>
            <dl class="asset-facts" aria-live="polite">
                <dt>Permissions</dt><dd class="tabular-nums"><span x-text="selected.length">{{ $selected->count() }}</span> / {{ count($ids) }}</dd>
                <dt>Modules</dt><dd class="tabular-nums"><span x-text="grantedModules"></span> / {{ $groups->count() }}</dd>
                @if($role)
                    <dt>Members</dt>
                    <dd><a class="asset-link" href="{{ route('users.index', ['role' => [$role->name]]) }}">{{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}</a></dd>
                @endif
            </dl>
            <p class="ui-meta" x-show="!selected.length" x-cloak>No permissions selected.</p>
            <div class="grid gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                <button type="submit" class="asset-primary">
                    <i data-lucide="check" class="size-4" aria-hidden="true"></i>{{ $role ? 'Save Changes' : 'Save Role' }}
                </button>
                <a class="asset-action" href="{{ route('roles.index') }}">Cancel</a>
            </div>
        </aside>
    </form>
</div>
