@extends('layouts.app', ['title' => 'Ticket Dashboard'])

@section('content')
@php
    $filters = array_filter(request()->only(['status_id', 'priority_id', 'category_id']));
    $queue = route('tickets.index', $filters);
    $resolutionRate = $totalTickets ? round($resolved * 100 / $totalTickets, 1).'%' : '—';
    $response = match (true) {
        $avgResponse === null => '—',
        $avgResponse >= 60 => round($avgResponse / 60, 1).' hr',
        default => round($avgResponse).' min',
    };
    $metrics = [
        ['Total Tickets', 'tickets', $totalTickets, $queue,
            $totalTickets ? number_format($resolved).' resolved · '.$resolutionRate : 'No tickets yet', false],
        ['Open Tickets', 'inbox', $openTickets, route('tickets.index', $filters + ['tab' => 'open']),
            number_format($openUnassigned).' unassigned', $openUnassigned > 0],
        ['Assigned to Me', 'user-check', $myTickets, route('tickets.index', $filters + ['tab' => 'assigned_to_me']),
            number_format($myOpenTickets).' still open', false],
        ['Avg First Response', 'message-square', $response, $queue,
            $avgResolution !== null ? 'Avg resolution '.round($avgResolution, 1).' hr' : 'No resolution times yet', false],
    ];
@endphp
<div class="ui-dashboard space-y-4 xl:space-y-5" x-data="{ filtersOpen: @js($activeFiltersCount > 0) }">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="ui-page-title">Support Operations</h1>
            <p class="ui-muted mt-1">Ticket volume, response times, and team assignments.</p>
        </div>
        <div class="flex items-center gap-2 max-sm:w-full">
            <x-ui.button variant="outline" x-on:click="filtersOpen = !filtersOpen" x-bind:aria-expanded="filtersOpen"
                aria-controls="ticket-dashboard-filters" class="max-sm:flex-1 max-sm:px-2">
                <i data-lucide="sliders-horizontal" aria-hidden="true"></i> Filters
                @if($activeFiltersCount)
                    <x-ui.badge>{{ $activeFiltersCount }}</x-ui.badge>
                @endif
            </x-ui.button>
            <x-ui.button variant="outline" :href="route('tickets.export', $filters + request()->only(['year', 'month']))" title="Export tickets" class="max-sm:w-11">
                <i data-lucide="download" aria-hidden="true"></i> <span class="max-sm:sr-only">Export</span>
            </x-ui.button>
            <x-ui.button :href="route('tickets.create')" class="max-sm:flex-1 max-sm:px-2">
                <i data-lucide="plus" aria-hidden="true"></i> New Ticket
            </x-ui.button>
        </div>
    </header>

    <form id="ticket-dashboard-filters" action="{{ route('ticket-dashboard') }}" method="GET" x-show="filtersOpen" x-cloak
        class="ui-panel grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.2fr_auto] lg:items-end">
        @foreach(request()->only(['year', 'month']) as $field => $value)
            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
        @endforeach
        @foreach([
            ['status_id', 'Status', 'All statuses', $statuses, $filterStatusId],
            ['priority_id', 'Priority', 'All priorities', $priorities, $filterPriorityId],
            ['category_id', 'ITSM Category', 'All categories', $categories, $filterCategoryId],
        ] as [$field, $label, $placeholder, $options, $selected])
            <div class="min-w-0">
                <x-ui.input type="select" :name="$field" :label="$label">
                    <option value="">{{ $placeholder }}</option>
                    @foreach($options as $option)
                        <option value="{{ $option->id }}" @selected($option->id == $selected)>{{ $option->name }}</option>
                    @endforeach
                </x-ui.input>
            </div>
        @endforeach
        <div class="flex items-end justify-end gap-2">
            <x-ui.button variant="outline" :href="route('ticket-dashboard')">Clear All</x-ui.button>
            <x-ui.button type="submit">Apply</x-ui.button>
        </div>
    </form>

    <x-dashboard.metrics label="Ticket summary" :items="$metrics" />

    <div class="grid gap-4 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.timeline title="Ticket Volume" :views="[
            'volume' => ['Ticket Volume', ['created' => 'Created', 'completed' => 'Completed'], $ticketTimeframes],
        ]" />
        <x-dashboard.breakdown title="Status Breakdown" :data="$chartStatusData" unit="Tickets" ring
            :url="$queue" empty="No ticket statuses to display." />
    </div>

    <section class="ui-panel p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="ui-title">Ticket Resolution</h2>
            <span class="ui-muted">{{ number_format($unassigned) }} unassigned across all statuses</span>
        </div>
        <ul class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach($stages as $stage => $count)
                @php($share = $totalTickets ? round($count * 100 / $totalTickets, 1) : 0)
                <li class="flex flex-col">
                    <span class="ui-muted flex-1">{{ $stage }}</span>
                    <div class="mt-1 flex items-baseline justify-between gap-2 tabular-nums">
                        <strong class="text-lg font-semibold">{{ number_format($count) }}</strong>
                        <span class="ui-meta">{{ $share }}%</span>
                    </div>
                    <div class="mt-2 h-1.5 rounded-full bg-gray-100 dark:bg-gray-800" aria-hidden="true">
                        <div class="h-full rounded-full bg-brand-500" style="width: {{ $share }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    <x-dashboard.records title="Recent Support Tickets" description="Latest requests and incidents"
        :columns="['Ticket / Category', 'Requester', 'Linked Asset', 'Assigned To', 'Priority / Status']"
        :has-rows="$recentTickets->isNotEmpty()" :href="$queue" action="View All Tickets"
        :empty="$activeFiltersCount ? 'No tickets match the selected filters.' : 'No support tickets yet.'">
        @foreach($recentTickets as $ticket)
            <tr>
                <td class="asset-identity">
                    <a href="{{ route('tickets.show', $ticket) }}" class="dashboard-link">#{{ $ticket->request_id }}</a>
                    <span class="ui-meta ml-1">{{ $ticket->created_at?->format('d M Y, H:i') }}</span>
                    @if($ticket->subject)
                        <span class="mt-1 block font-medium">{{ $ticket->subject }}</span>
                    @endif
                    <small>{{ $ticket->ticketCategory?->name ?? $ticket->category?->name ?? 'Uncategorized' }}</small>
                </td>
                <td data-label="Requester">
                    {{ $ticket->requester_name ?? $ticket->requesterUser?->name ?? '—' }}
                    <small>{{ $ticket->requesterDepartment?->name ?? $ticket->requesterUser?->department?->name }}</small>
                </td>
                <td data-label="Linked Asset">
                    @if($ticket->asset)
                        <a href="{{ route('assets.show', $ticket->asset) }}" class="dashboard-link font-mono text-theme-xs">{{ $ticket->asset->asset_tag ?? $ticket->asset->name }}</a>
                        <small>{{ $ticket->asset->product?->brand?->name }} {{ $ticket->asset->product?->name }}</small>
                    @else
                        —
                    @endif
                </td>
                <td data-label="Assigned To">
                    {{ $ticket->assignedTo?->name ?? 'Unassigned' }}
                    <small>{{ $ticket->assignedTo?->department?->name }}</small>
                </td>
                <td data-label="Priority / Status">
                    <div class="flex flex-wrap gap-1.5">
                        <x-ui.badge :color="$ticket->priority?->color ?? 'light'">{{ $ticket->priority?->name ?? 'No priority' }}</x-ui.badge>
                        <x-ui.badge :color="$ticket->status?->color ?? 'light'">{{ $ticket->status?->name ?? 'No status' }}</x-ui.badge>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-dashboard.records>

    <div class="grid gap-4 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.breakdown title="Top Categories" :data="$categoryChart" caption="Five most frequent issue categories" />
        <x-dashboard.breakdown title="Priority Distribution" :data="$priorityChart" caption="Tickets by urgency" />
        <x-dashboard.breakdown title="Classification" :data="$typeChart" caption="Tickets by request type" />
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/dashboard-charts.js')
@endpush
