@extends('layouts.app', ['title' => $isStaff ? 'Support Tickets' : 'My Support Tickets'])

@section('content')
    @php
        $heading = $isStaff ? 'Support Tickets' : 'My Support Tickets';
        $tabLabels = [
            'total' => [$isStaff ? 'All Tickets' : 'All My Tickets', 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
            'open' => ['Open', 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300'],
            'assigned_to_me' => ['Assigned to Me', 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
            'unassigned' => ['Unassigned', 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300'],
            'created_today' => ['Created Today', 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
            'new' => ['New', 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300'],
            'in_progress' => ['In Progress', 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
            'pending' => ['Pending', 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300'],
            'closed' => ['Closed', 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300'],
        ];
        $tabs = [];
        foreach ($ticketSummary as $key => $count) {
            [$label, $badge] = $tabLabels[$key];
            $tabs[] = ['key' => $key === 'total' ? null : $key, 'label' => $label, 'badge' => $badge, 'count' => $count];
        }
        $sorts = ['request_id' => 'Ticket', 'created_at' => 'Created', 'requester_name' => 'Requester', 'priority' => 'Priority', 'status' => 'Status'];
        $options = fn ($items) => $items->map(fn ($item) => ['id' => $item->id, 'text' => $item->name])->all();
        $filterOptions = [
            'status_id' => ['Status', 'All statuses', $options($statuses)],
            'priority_id' => ['Priority', 'All priorities', $options($priorities)],
            'ticket_category_id' => ['Category', 'All categories', [['id' => 'general', 'text' => 'General'], ...$options($categories)]],
            'company_id' => ['Company', 'All companies', $options($companies)],
            'department_id' => ['Department', 'All departments', $options($departments)],
        ];
        $filterKeys = [...array_keys($filterOptions), 'category_id', 'start_date', 'end_date', 'from_date', 'to_date', 'created_from', 'created_to'];
    @endphp

    <div class="space-y-4" x-data="{
        pageIds: @js($isStaff ? $tickets->pluck('id') : []),
        selectedTickets: [],
        get selectAll() { return this.pageIds.length > 0 && this.selectedTickets.length === this.pageIds.length },
        toggleAll() { this.selectedTickets = this.selectAll ? [] : [...this.pageIds] }
    }">
        <x-assets.page-header :heading="$heading"
            :description="$isStaff ? 'Assign support requests, track SLA deadlines and resolve issues.' : 'Report an issue, follow its progress and reply to the IT team.'" />

        <div class="asset-surface">
            <x-assets.list-toolbar :tabs="$tabs" :current="$currentTab" placeholder="Search tickets..."
                :filter-keys="$filterKeys" :sorts="$tickets->isNotEmpty() ? $sorts : []" :selectable="$isStaff && $tickets->isNotEmpty()">
                <x-slot:actions>
                    @if($isStaff)
                        <button type="button" class="asset-action" aria-haspopup="dialog" @click="$dispatch('export-tickets')">
                            <i data-lucide="download" class="size-4" aria-hidden="true"></i> Export Excel
                        </button>
                    @endif
                    <a href="{{ route('tickets.create') }}" class="asset-primary">
                        <i data-lucide="plus" class="size-4" aria-hidden="true"></i> Create Ticket
                    </a>
                </x-slot:actions>
                @include('pages.tickets._filters')
            </x-assets.list-toolbar>

            @if($isStaff)
                <form x-show="selectedTickets.length" x-cloak action="{{ route('tickets.bulk-delete') }}" method="POST"
                      onsubmit="return confirm('Delete all selected tickets?')"
                      class="flex flex-wrap items-center gap-3 border-t border-brand-100 bg-brand-50 px-4 py-2 dark:border-gray-800 dark:bg-brand-500/10">
                    @csrf
                    <template x-for="id in selectedTickets" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <span class="text-theme-sm font-medium" aria-live="polite"><span x-text="selectedTickets.length"></span> selected</span>
                    <button type="button" class="asset-link" @click="selectedTickets = []">Clear selection</button>
                    <x-ui.button type="submit" size="sm" variant="danger" class="ml-auto">
                        <i data-lucide="trash-2" aria-hidden="true" class="size-4"></i> Delete Selected
                    </x-ui.button>
                </form>
            @endif

            <div class="lg:overflow-x-auto">
                <table class="asset-grid ui-table">
                    <caption class="sr-only">{{ $heading }}</caption>
                    <thead>
                        <tr>
                            @if($isStaff)
                                <th scope="col" class="w-10 text-center">
                                    <input type="checkbox" class="asset-select" :checked="selectAll" @change="toggleAll()"
                                           x-effect="$el.indeterminate = selectedTickets.length > 0 && !selectAll" aria-label="Select all tickets on this page">
                                </th>
                            @endif
                            @foreach($sorts as $column => $label)
                                <th scope="col" @class(['lg:w-[26%]' => $column === 'request_id', 'lg:pl-4!' => !$isStaff && $loop->first])>
                                    <x-common.sortable-header :column="$column" :label="$label" />
                                </th>
                            @endforeach
                            <th scope="col">SLA</th>
                            <th scope="col">Assignee</th>
                            <th scope="col" class="asset-controls">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tickets as $ticket)
                            @php
                                $requester = $ticket->requester_name ?: $ticket->requesterUser?->name;
                                $department = $ticket->requesterDepartment?->name ?? $ticket->requesterUser?->department?->name;
                                [$slaLabel, $slaIcon, $slaClass] = match (true) {
                                    $ticket->status?->is_closed && $ticket->slaStatus?->code === 'BREACHED' => ['Breached', 'circle-alert', 'text-error-700 dark:text-error-300'],
                                    (bool) $ticket->status?->is_closed => ['Fulfilled', 'circle-check', 'text-success-700 dark:text-success-300'],
                                    (bool) $ticket->status?->is_paused => ['Paused', 'circle-pause', 'text-gray-600 dark:text-gray-400'],
                                    $ticket->isSlaOverdue() => ['Overdue', 'alarm-clock', 'text-error-700 dark:text-error-300'],
                                    default => ['On track', 'clock', 'text-success-700 dark:text-success-300'],
                                };
                            @endphp
                            <tr @if($isStaff) :aria-selected="selectedTickets.includes({{ $ticket->id }})" @endif>
                                @if($isStaff)
                                    <td class="asset-pick">
                                        <label class="flex size-10 cursor-pointer items-center justify-center">
                                            <input type="checkbox" class="asset-select" value="{{ $ticket->id }}" x-model.number="selectedTickets"
                                                   aria-label="Select ticket #{{ $ticket->request_id }}">
                                        </label>
                                    </td>
                                @endif
                                <td @class(['asset-identity wrap-anywhere max-lg:pr-14!', 'lg:pl-4!' => !$isStaff])>
                                    <a href="{{ route('tickets.show', $ticket) }}" class="group block">
                                        <span class="text-brand-600 group-hover:underline dark:text-brand-400">#{{ $ticket->request_id }}</span>
                                        <span @class([
                                            'block font-sans text-theme-sm font-medium text-gray-900 group-hover:text-brand-600 dark:text-white dark:group-hover:text-brand-400 wrap-anywhere',
                                            'lg:line-clamp-2' => !$ticket->placement_event,
                                        ])
                                              title="{{ $ticket->display_subject }}">{{ $ticket->display_subject }}</span>
                                    </a>
                                    <span class="ui-meta">{{ $ticket->ticketCategory?->name ?? $ticket->category?->name ?? 'General' }}</span>
                                </td>
                                <td data-label="Created">
                                    @if($ticket->created_at)
                                        <time datetime="{{ $ticket->created_at->toIso8601String() }}" class="tabular-nums lg:whitespace-nowrap">
                                            {{ $ticket->created_at->format('d M Y') }}
                                            <span class="ui-meta block">{{ $ticket->created_at->format('H:i') }}</span>
                                        </time>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="Requester" class="wrap-anywhere lg:max-w-40">
                                    <span class="font-medium">{{ $requester ?: '—' }}</span>
                                    @if($department)<span class="ui-meta block">{{ $department }}</span>@endif
                                </td>
                                <td data-label="Priority">
                                    @if($ticket->priority)
                                        <x-ui.badge size="sm" :color="$ticket->priority->color ?? 'secondary'" :feather-icon="$ticket->priority->icon ?: 'flag'">
                                            {{ $ticket->priority->name }}
                                        </x-ui.badge>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="Status">
                                    @if($ticket->status)
                                        <x-ui.badge size="sm" :color="$ticket->status->color ?? 'primary'" :feather-icon="$ticket->status->icon ?: 'disc'">
                                            {{ $ticket->status->name }}
                                        </x-ui.badge>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="SLA">
                                    <span class="inline-flex items-center gap-1 text-theme-xs font-medium whitespace-nowrap {{ $slaClass }}">
                                        <i data-lucide="{{ $slaIcon }}" class="size-3.5" aria-hidden="true"></i>{{ $slaLabel }}
                                    </span>
                                    @if($ticket->sla_due_at && !$ticket->status?->is_closed && !$ticket->status?->is_paused)
                                        <time class="ui-meta block" datetime="{{ $ticket->sla_due_at->toIso8601String() }}" title="{{ $ticket->sla_due_at->format('d M Y H:i') }}">
                                            {{ $ticket->sla_due_at->format('d M, H:i') }}
                                        </time>
                                    @endif
                                </td>
                                <td data-label="Assignee" class="wrap-anywhere lg:max-w-40">
                                    @if($ticket->assignedTo)
                                        <span class="font-medium">{{ $ticket->assignedTo->name }}</span>
                                        @if($ticket->assignedTo->department)
                                            <span class="ui-meta block">{{ $ticket->assignedTo->department->name }}</span>
                                        @endif
                                    @else
                                        <span class="ui-meta">Unassigned</span>
                                    @endif
                                </td>
                                <td class="asset-controls asset-row-menu">
                                    @include('pages.tickets._actions')
                                </td>
                            </tr>
                        @empty
                            <x-empty-state :columns="$isStaff ? 9 : 8" variant="activity" title="No tickets yet"
                                description="Create a ticket to report an issue or request support."
                                action-label="Create Ticket" :action-href="route('tickets.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$tickets" />
        </div>

        @if($isStaff)
            @include('pages.tickets._dialogs')
        @endif
    </div>
@endsection
