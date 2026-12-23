@extends('layouts.app', ['title' => 'Projects'])

@section('content')
<div class="space-y-4" x-data="{
    openCreateModal: false,
    selectedProjects: [],
    selectAll: false,
    toggleAll() {
        this.selectAll = !this.selectAll;
        if (this.selectAll) {
            this.selectedProjects = Array.from(document.querySelectorAll('.project-checkbox')).map(el => parseInt(el.value));
        } else {
            this.selectedProjects = [];
        }
    },
    toggleProject(id) {
        const index = this.selectedProjects.indexOf(id);
        if (index > -1) {
            this.selectedProjects.splice(index, 1);
        } else {
            this.selectedProjects.push(id);
        }
        this.selectAll = this.selectedProjects.length === document.querySelectorAll('.project-checkbox').length;
    }
}">
    <x-common.page-breadcrumb pageTitle="Projects" />
    <p class="-mt-3 ui-muted">
        Manage IT projects, operations, infrastructure rollouts, and task progress.
    </p>

    @if(session('success'))
        <x-ui.alert variant="success" message="{{ session('success') }}" />
    @endif

    <!-- Bulk Action Form -->
    <form id="bulkDeleteProjectsForm" action="{{ route('projects.bulk-delete') }}" method="POST" class="hidden">
        @csrf
        <template x-for="id in selectedProjects" :key="id">
            <input type="hidden" name="ids[]" :value="id">
        </template>
    </form>

    <!-- Bulk Action Bar -->
    <div x-show="selectedProjects.length > 0"
        x-transition
        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-100 bg-brand-50/50 p-3 dark:border-brand-900/30 dark:bg-brand-500/10"
        style="display: none;">
        <div class="flex items-center gap-2">
            <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
            <span class="text-xs font-semibold text-brand-700 dark:text-brand-400">
                <span x-text="selectedProjects.length"></span> projects selected.
            </span>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <button type="button" @click="if (confirm('Are you sure you want to delete selected projects?')) { document.getElementById('bulkDeleteProjectsForm').submit(); }"
                class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                Delete Selected
            </button>
        </div>
    </div>

    <!-- Unified Table Card -->
    <div class="asset-surface">
        @php
            $tabs = [
                ['key' => null, 'label' => 'All Projects', 'count' => $summary['total'] ?? 0, 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                ['key' => 'today', 'label' => 'Added Today', 'count' => $summary['today'] ?? 0, 'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
            ];
        @endphp
        <x-assets.list-toolbar placeholder="Search projects"
            :tabs="$tabs" :current="request('tab')" :filter-keys="['status']" :selectable="$projects->isNotEmpty()">
            <x-slot:actions>
                <button type="button" class="asset-primary" @click="openCreateModal = true"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Create Project</button>
            </x-slot:actions>
            <label class="asset-field">Status
                <select name="status" class="asset-input">
                    <option value="">All Statuses</option>
                    @foreach($projectStatuses as $st)
                        <option value="{{ $st->id }}" {{ request('status') == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
            </label>
        </x-assets.list-toolbar>

        <div class="min-w-0 lg:overflow-x-auto">
            <table class="asset-grid ui-table ui-directory">
                <thead>
                    <tr>
                        <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($projects->isEmpty())></th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Project</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Status</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Progress</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Team</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Budget</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Due Date</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Priority</th>
                        <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($projects as $project)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition" :aria-selected="selectedProjects.includes({{ $project->id }})">
                            <td class="asset-pick text-center"><input type="checkbox" value="{{ $project->id }}" class="project-checkbox asset-select" :checked="selectedProjects.includes({{ $project->id }})" @click="toggleProject({{ $project->id }})" aria-label="Select record {{ $project->id }}"></td>
                            <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                <div class="flex flex-col">
                                    <a href="{{ route('projects.show', $project) }}" class="font-semibold text-gray-900 hover:text-brand-600 dark:text-white transition">
                                        {{ $project->name }}
                                    </a>
                                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                        <span class="font-mono text-theme-xs font-bold text-brand-600 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/10 px-1.5 py-0.2 rounded">{{ $project->code }}</span>
                                        <span class="text-theme-xs text-gray-400 dark:text-gray-500">• {{ $project->owner?->name ?? 'Unassigned' }}</span>
                                        @if($project->ticket)
                                            <a href="{{ route('tickets.show', $project->ticket_id) }}" class="inline-flex items-center gap-1 rounded bg-emerald-50 text-emerald-700 px-1.5 py-0.2 text-theme-xs font-medium dark:bg-emerald-500/10 dark:text-emerald-300 hover:underline">
                                                <i data-lucide="ticket" class="w-2.5 h-2.5"></i> #{{ $project->ticket->request_id }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td data-label="Status">
                                @php
                                    $stRel = $project->statusRel;
                                    $stName = $stRel ? $stRel->name : ucfirst(str_replace('_', ' ', $project->status));
                                    $stColor = $stRel ? $stRel->color : 'info';
                                    $stIcon = $stRel ? $stRel->icon : 'clock';
                                @endphp
                                <x-ui.badge :color="$stColor" variant="light" size="sm" :featherIcon="$stIcon">
                                    {{ $stName }}
                                </x-ui.badge>
                            </td>
                            <td class="w-44" data-label="Progress">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-gray-100 dark:bg-gray-800 h-1.5 rounded-full overflow-hidden">
                                        <div class="bg-brand-500 h-1.5 rounded-full transition-all duration-300" style="width: {{ $project->progress_percentage }}%"></div>
                                    </div>
                                    <span class="text-theme-xs font-bold text-gray-700 dark:text-gray-300 w-9 text-end">{{ $project->progress_percentage }}%</span>
                                </div>
                            </td>
                            <td data-label="Team">
                                @php
                                    $teamMembers = $project->tasks->pluck('assignedTo')->filter()->unique('id')->take(4);
                                @endphp
                                <div class="flex items-center -space-x-1.5">
                                    @forelse($teamMembers as $member)
                                        @php
                                            $initials = strtoupper(substr($member->name, 0, 2));
                                        @endphp
                                        <span title="{{ $member->name }}" class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-50 text-theme-xs font-bold text-brand-600 ring-2 ring-white dark:bg-brand-500/20 dark:text-brand-300 dark:ring-gray-900">
                                            {{ $initials }}
                                        </span>
                                    @empty
                                        <span class="text-theme-xs text-gray-400 italic">No team</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="font-medium text-gray-900 dark:text-white" data-label="Budget">
                                {{ $project->budget ? 'Rp ' . number_format($project->budget, 0, ',', '.') : '-' }}
                            </td>
                            <td class="text-gray-600 dark:text-gray-400" data-label="Due Date">
                                {{ $project->due_date ? $project->due_date->format('d M Y') : '-' }}
                            </td>
                            <td data-label="Priority">
                                @php
                                    $prColor = match(strtolower($project->priority)) {
                                        'low' => 'info',
                                        'medium' => 'warning',
                                        'high' => 'danger',
                                        'urgent' => 'danger',
                                        default => 'secondary'
                                    };
                                    $prIcon = match(strtolower($project->priority)) {
                                        'urgent' => 'alert-triangle',
                                        default => 'flag'
                                    };
                                @endphp
                                <x-ui.badge :color="$prColor" variant="light" size="sm" :featherIcon="$prIcon">
                                    {{ ucfirst($project->priority ?: 'medium') }}
                                </x-ui.badge>
                            </td>
                            <td class="asset-row-menu text-end">
                                <x-assets.row-actions :tag="$project->name ?? $project->id">
                                    <a href="{{ route('projects.show', $project) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                        <i data-lucide="columns" class="w-3.5 h-3.5 text-gray-400"></i>
                                        View Board
                                    </a>

                                    <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>

                                    <form action="{{ route('projects.destroy', $project) }}" method="POST" onsubmit="return confirm('Delete this project?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10 transition-colors">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            Delete Project
                                        </button>
                                    </form>
                                </x-assets.row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state columns="9" title="No projects yet"
                            description="Create a project to organize tasks and track your team's progress.">
                            <button type="button" class="empty-primary" @click="openCreateModal = true"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Create Project</button>
                        </x-empty-state>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-common.table-pagination :paginator="$projects" />
    </div>

    <!-- Modal Create Project -->
    <div x-show="openCreateModal" class="fixed inset-0 z-[99999] flex items-center justify-center overflow-y-auto bg-black/50 backdrop-blur-xs p-4" x-cloak>
        <div class="w-full max-w-lg my-auto max-h-[90vh] overflow-y-auto rounded-xl bg-white p-5 shadow-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Create New Project</h3>
                <button type="button" @click="openCreateModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="{{ route('projects.store') }}" method="POST" class="space-y-3.5 text-left">
                @csrf
                <div>
                    <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Project Name <span class="text-error-500">*</span></label>
                    <input id="name" type="text" name="name" required placeholder="e.g. Infrastructure Rollout 2026"
                        class="asset-input"/>
                </div>

                <div>
                    <x-form.searchable-select name="owner_id" label="Project Manager / Owner" :options="$userOpts" :selected="old('owner_id')" placeholder="Select Owner" input-class="asset-input" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-form.searchable-select name="status_id" label="Status" :options="$statusOpts" :selected="old('status_id')" placeholder="Select Status" input-class="asset-input" />
                    </div>
                    <div>
                        <x-form.searchable-select name="priority" label="Priority" :options="[['id' => 'low', 'text' => 'Low'], ['id' => 'medium', 'text' => 'Medium'], ['id' => 'high', 'text' => 'High'], ['id' => 'urgent', 'text' => 'Urgent']]" :selected="old('priority', 'medium')" placeholder="Select Priority" required="true" input-class="asset-input" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="start_date" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Start Date</label>
                        <input id="start_date" type="date" name="start_date" value="{{ old('start_date') }}" class="asset-input"/>
                    </div>
                    <div>
                        <label for="due_date" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Due Date</label>
                        <input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}" class="asset-input"/>
                    </div>
                </div>

                <div class="space-y-2 rounded-lg border border-gray-100 bg-gray-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/30">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-gray-800 dark:text-gray-200">Ticket Integration</label>
                    </div>
                    <div>
                        <x-form.searchable-select name="ticket_id" label="Link Existing Ticket" :options="$ticketOpts" :selected="old('ticket_id')" placeholder="None (or create new below)" input-class="asset-input" />
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer pt-1">
                        <input type="checkbox" name="auto_create_ticket" value="1" class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900" {{ old('auto_create_ticket', '1') ? 'checked' : '' }}>
                        <span class="text-xs text-gray-700 dark:text-gray-300 font-medium">Auto-create Helpdesk Ticket for this Project</span>
                    </label>
                </div>

                <div>
                    <label for="description" class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Description</label>
                    <textarea id="description" name="description" rows="3" class="asset-input"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="openCreateModal = false" class="rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 transition">Cancel</button>
                    <button type="submit" class="rounded-lg bg-brand-500 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-600 transition">Save Project</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
