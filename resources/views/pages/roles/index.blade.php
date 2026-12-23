@extends('layouts.app', ['title' => 'Roles'])

@section('content')
    @php
        $tabs = [
            ['key' => null, 'label' => 'All Roles', 'count' => $summary['total'], 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
            ['key' => 'assigned', 'label' => 'Assigned', 'count' => $summary['assigned'], 'badge' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300'],
            ['key' => 'unassigned', 'label' => 'Unassigned', 'count' => $summary['unassigned'], 'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300'],
        ];
        $sorts = ['name' => 'Role', 'users_count' => 'Members', 'permissions_count' => 'Permissions'];
        $menuItem = 'flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium hover:bg-gray-50 dark:hover:bg-white/5';
    @endphp
    <div class="space-y-4">
        <x-assets.page-header heading="Roles" description="Review who has each role and manage access by module." />
        <x-admin.access-nav />

        <div class="asset-surface">
            <x-assets.list-toolbar :tabs="$tabs" :current="$tab" placeholder="Search roles" :sorts="$roles->isNotEmpty() ? $sorts : []">
                <x-slot:actions>
                    <a href="{{ route('roles.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Role</a>
                </x-slot:actions>
            </x-assets.list-toolbar>

            <table class="asset-grid ui-table lg:table-fixed">
                <caption class="sr-only">Roles, assigned users and module permissions</caption>
                <thead>
                    <tr>
                        <th scope="col" class="w-[26%] pl-4!"><x-common.sortable-header column="name" label="Role" /></th>
                        <th scope="col" class="w-32"><x-common.sortable-header column="users_count" label="Members" /></th>
                        <th scope="col"><x-common.sortable-header column="permissions_count" label="Permissions" /></th>
                        <th scope="col" class="w-32">Created</th>
                        <th scope="col" class="w-20 pr-4! text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        @php
                            $edit = route('roles.edit', $role);
                            $members = route('users.index', ['role' => [$role->name]]);
                            $modules = $role->permissions->groupBy(fn ($permission) => Str::before($permission->name, '.'));
                            $label = \App\Helpers\AccessLabel::format($role->name);
                        @endphp
                        <tr class="align-top">
                            <td class="asset-identity wrap-anywhere max-lg:pr-12 lg:pl-4!">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                        <i data-lucide="shield-check" class="size-5" aria-hidden="true"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ $edit }}" class="font-sans! text-theme-sm! text-gray-900 hover:text-brand-600 hover:underline dark:text-white/90">{{ $label }}</a>
                                        @if($role->name !== $label)<p class="ui-meta font-mono">{{ $role->name }}</p>@endif
                                    </div>
                                </div>
                            </td>
                            <td data-label="Members">
                                @if($role->users_count)
                                    <a class="asset-link inline-flex min-h-9 items-center gap-1.5" href="{{ $members }}" aria-label="View users with role {{ $role->name }}">
                                        <i data-lucide="users" class="size-4" aria-hidden="true"></i>{{ number_format($role->users_count) }} {{ Str::plural('user', $role->users_count) }}
                                    </a>
                                @else
                                    <x-ui.badge size="sm" color="secondary">Unassigned</x-ui.badge>
                                @endif
                            </td>
                            <td data-label="Permissions" class="asset-wide wrap-anywhere max-lg:row-start-3">
                                @if($modules->isEmpty())
                                    <span class="ui-meta">No permissions assigned</span>
                                @else
                                    <details class="group">
                                        <summary class="flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-lg text-theme-sm font-medium hover:text-brand-600 focus-visible:outline-brand-500 dark:hover:text-brand-300">
                                            <span class="rounded-md bg-gray-100 px-2 py-1 text-xs font-semibold tabular-nums dark:bg-gray-800">{{ $role->permissions_count }}</span>
                                            <span>{{ Str::plural('permission', $role->permissions_count) }} <span class="ui-meta">in {{ $modules->count() }} {{ Str::plural('module', $modules->count()) }}</span></span>
                                            <i data-lucide="chevron-down" class="size-4 shrink-0 text-gray-500 group-open:rotate-180" aria-hidden="true"></i>
                                        </summary>
                                        <dl class="my-2 divide-y divide-gray-200 rounded-lg bg-gray-50 px-3 text-xs dark:divide-gray-800 dark:bg-gray-950">
                                            @foreach($modules as $module => $grants)
                                                <div class="grid gap-1 py-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                                                    <dt class="font-semibold">{{ \App\Helpers\AccessLabel::format($module) }}</dt>
                                                    <dd class="text-gray-600 dark:text-gray-400">{{ $grants->map(fn ($p) => \App\Helpers\AccessLabel::format(Str::after($p->name, '.')))->join(', ') }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @endif
                            </td>
                            <td data-label="Created" class="ui-meta tabular-nums">{{ $role->created_at?->format('d M Y') ?? '—' }}</td>
                            <td class="asset-row-menu text-right lg:pr-4!">
                                <x-assets.row-actions :tag="$role->name">
                                    <a class="{{ $menuItem }}" href="{{ $edit }}"><i data-lucide="pencil" class="size-4" aria-hidden="true"></i>Edit Role</a>
                                    <a class="{{ $menuItem }}" href="{{ $members }}"><i data-lucide="users" class="size-4" aria-hidden="true"></i>View Members</a>
                                    @unless(in_array($role->name, ['super_admin', 'Super Admin', 'Admin'], true))
                                        <form action="{{ route('roles.destroy', $role) }}" method="POST" onsubmit="return confirm('Delete this role and remove it from {{ $role->users_count }} assigned accounts?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="{{ $menuItem }} text-error-700 dark:text-error-400"><i data-lucide="trash-2" class="size-4" aria-hidden="true"></i>Delete Role</button>
                                        </form>
                                    @endunless
                                </x-assets.row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state columns="5" variant="people" title="No roles yet" description="Create a role to group permissions for your team."
                            action-label="Add Role" :action-href="route('roles.create')" />
                    @endforelse
                </tbody>
            </table>
            <x-common.table-pagination :paginator="$roles" />
        </div>
    </div>
@endsection
