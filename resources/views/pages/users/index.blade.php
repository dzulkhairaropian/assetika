@extends('layouts.app', ['title' => 'Users'])

@section('content')
    @php
        $tabs = [
            ['key' => null, 'label' => 'All Users', 'count' => $summary['total'], 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
            ['key' => 'active', 'label' => 'Active', 'count' => $summary['active'], 'badge' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300'],
            ['key' => 'inactive', 'label' => 'Inactive', 'count' => $summary['inactive'], 'badge' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300'],
            ['key' => 'today', 'label' => 'Added Today', 'count' => $summary['today'], 'badge' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300'],
        ];
        $sorts = ['name' => 'Employee', 'email' => 'Email', 'is_active' => 'Status', 'created_at' => 'Added'];
        $filters = [
            'role' => ['Role', $roles], 'company_id' => ['Company', $companies],
            'department_id' => ['Department', $departments], 'position_id' => ['Job position', $positions],
            'location_id' => ['Location', $locations],
        ];
        $selectable = $users->getCollection()->reject(fn ($account) => $account->is(auth()->user()))->modelKeys();
        $menuItem = 'flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium hover:bg-gray-50 dark:hover:bg-white/5';
    @endphp
    <div class="space-y-4" x-data="{
        ids: @js(array_values($selectable)), selected: [],
        get selectAll() { return this.ids.length > 0 && this.selected.length === this.ids.length },
        toggleAll() { this.selected = this.selectAll ? [] : [...this.ids] }
    }">
        <x-assets.page-header heading="Users" description="Manage employee accounts, organization details and sign-in access." />
        <x-admin.access-nav />

        <div class="asset-surface">
            <x-assets.list-toolbar :tabs="$tabs" :current="$tab" :tab-aliases="['is_active']" :mobile-grid="true"
                placeholder="Search name, email, role or department" :filter-keys="array_keys($filters)"
                :sorts="$users->isNotEmpty() ? $sorts : []" :selectable="count($selectable) > 0">
                <x-slot:actions>
                    <a href="{{ route('users.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add User</a>
                </x-slot:actions>
                @foreach($filters as $key => [$label, $items])
                    <x-form.searchable-select :name="$key" :label="$label" :placeholder="'All '.Str::plural(strtolower($label))"
                        :options="$items->map(fn ($item) => ['id' => $key === 'role' ? $item->name : $item->id, 'text' => $key === 'role' ? \App\Helpers\AccessLabel::format($item->name) : $item->name.($key === 'department_id' && $item->company ? ' · '.$item->company->name : '')])->all()"
                        :selected="request($key)" :multiple="true" class="min-w-0" input-class="asset-input" />
                @endforeach
            </x-assets.list-toolbar>

            <form method="POST" action="{{ route('users.bulk-status') }}" x-show="selected.length" x-cloak
                  @submit="if ($event.submitter.name === 'delete' && !confirm('Delete ' + selected.length + ' selected accounts?')) $event.preventDefault()"
                  class="flex flex-wrap items-center gap-2 border-t border-brand-100 bg-brand-50 px-4 py-2 dark:border-gray-800 dark:bg-brand-500/10">
                @csrf
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <span class="text-theme-sm font-medium" aria-live="polite"><span x-text="selected.length"></span> selected</span>
                <button type="button" class="asset-link mr-auto min-h-10" @click="selected = []">Clear selection</button>
                <button type="submit" class="asset-action" name="is_active" value="1">Set Active</button>
                <button type="submit" class="asset-action" name="is_active" value="0">Set Inactive</button>
                <x-ui.button type="submit" variant="danger" size="sm" name="delete" formaction="{{ route('users.bulk-delete') }}">
                    <i data-lucide="trash-2" class="size-4" aria-hidden="true"></i>Delete Selected
                </x-ui.button>
            </form>

            <table class="asset-grid ui-table lg:table-fixed">
                <caption class="sr-only">Employee accounts and assigned access</caption>
                <thead>
                    <tr>
                        <th scope="col" class="w-11 text-center">
                            <input type="checkbox" class="asset-select" aria-label="Select all other accounts on this page" :disabled="!ids.length"
                                :checked="selectAll" @change="toggleAll()" x-effect="$el.indeterminate = selected.length > 0 && !selectAll">
                        </th>
                        <th scope="col" class="w-[27%]"><x-common.sortable-header column="name" label="Employee" /></th>
                        <th scope="col">Company &amp; Department</th>
                        <th scope="col" class="w-[17%]">Roles</th>
                        <th scope="col" class="w-28"><x-common.sortable-header column="is_active" label="Status" /></th>
                        <th scope="col" class="w-28"><x-common.sortable-header column="created_at" label="Added" /></th>
                        <th scope="col" class="w-20 pr-4! text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $account)
                        @php
                            $own = $account->is(auth()->user());
                            $edit = route('users.edit', $account);
                            $initials = Str::of($account->name)->squish()->explode(' ')->take(2)->map(fn ($name) => Str::upper(Str::substr($name, 0, 1)))->join('');
                        @endphp
                        <tr :aria-selected="selected.includes({{ $account->id }})">
                            <td class="asset-pick">
                                @unless($own)
                                    <label class="flex size-10 cursor-pointer items-center justify-center">
                                        <input type="checkbox" class="asset-select" aria-label="Select {{ $account->name }}" value="{{ $account->id }}" x-model.number="selected">
                                    </label>
                                @else
                                    <span class="ui-meta flex size-10 items-center justify-center">You</span>
                                @endunless
                            </td>
                            <td class="asset-identity">
                                <div class="flex items-center gap-2.5">
                                    <span aria-hidden="true" class="hidden size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700 sm:flex dark:bg-brand-500/15 dark:text-brand-300">{{ $initials }}</span>
                                    <div class="min-w-0 wrap-anywhere">
                                        <a class="font-sans! text-theme-sm! font-medium text-gray-900 hover:text-brand-600 hover:underline dark:text-white/90" href="{{ $edit }}">{{ $account->name }}</a>
                                        <p class="ui-meta">{{ $account->email }}</p>
                                        @if($account->phone)<p class="ui-meta">{{ $account->phone }}</p>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="asset-wide wrap-anywhere" data-label="Company &amp; Department">
                                <p class="font-medium">{{ $account->company?->name ?? 'No company' }}</p>
                                <p class="ui-meta">{{ $account->department?->name ?? 'No department' }}</p>
                                @if($account->position || $account->location)
                                    <p class="ui-meta">{{ collect([$account->position?->name, $account->location?->name])->filter()->join(' · ') }}</p>
                                @endif
                            </td>
                            <td data-label="Roles">
                                <div class="flex flex-wrap gap-1 wrap-anywhere">
                                    @forelse($account->roles as $role)
                                        <x-ui.badge size="sm" color="secondary" class="normal-case!" title="{{ $role->name }}">{{ \App\Helpers\AccessLabel::format($role->name) }}</x-ui.badge>
                                    @empty
                                        <span class="ui-meta">No role</span>
                                    @endforelse
                                </div>
                            </td>
                            <td data-label="Status">
                                <x-ui.badge size="sm" :color="$account->is_active ? 'success' : 'secondary'">{{ $account->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                            </td>
                            <td data-label="Added" class="ui-meta tabular-nums">{{ $account->created_at?->format('d M Y') ?? '—' }}</td>
                            <td class="asset-row-menu text-right lg:pr-4!">
                                <x-assets.row-actions :tag="$account->email">
                                    <a href="{{ $edit }}" class="{{ $menuItem }}"><i data-lucide="pencil" class="size-4" aria-hidden="true"></i>Edit User</a>
                                    @unless($own)
                                        <form method="POST" action="{{ route('users.bulk-status') }}">
                                            @csrf
                                            <input type="hidden" name="ids[]" value="{{ $account->id }}">
                                            <button type="submit" name="is_active" value="{{ $account->is_active ? '0' : '1' }}" class="{{ $menuItem }}">
                                                <i data-lucide="{{ $account->is_active ? 'user-minus' : 'user-check' }}" class="size-4" aria-hidden="true"></i>
                                                {{ $account->is_active ? 'Set Inactive' : 'Set Active' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('users.destroy', $account) }}" onsubmit="return confirm('Delete this user account?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="{{ $menuItem }} text-error-700 dark:text-error-400"><i data-lucide="trash-2" class="size-4" aria-hidden="true"></i>Delete User</button>
                                        </form>
                                    @endunless
                                </x-assets.row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state columns="7" variant="people" title="No users yet" description="Add a user to grant access to your organization."
                            action-label="Add User" :action-href="route('users.create')" />
                    @endforelse
                </tbody>
            </table>
            <x-common.table-pagination :paginator="$users" />
        </div>
    </div>
@endsection
