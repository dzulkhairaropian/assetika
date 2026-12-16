@extends('layouts.app')

@section('content')
@php
    $requester = $ticket->requester_name ?: ($ticket->requesterUser?->name ?? 'Requester');
    $isSlaOverdue = $ticket->isSlaOverdue();
    $slaBreached = $ticket->slaStatus?->code === 'BREACHED' || $isSlaOverdue;
@endphp
<div class="space-y-4" x-data="{ openProjectModal: false, statusModalOpen: @js($errors->hasAny(['status_id', 'completed_date', 'completed_time', 'actual_hours', 'resolution_notes'])) }">
    <x-common.page-breadcrumb pageTitle="Ticket Reply" :items="[['label' => 'Tickets', 'url' => route('tickets.index')]]" />

    @if (session('success'))
        <x-ui.alert variant="success" message="{{ session('success') }}" />
    @endif
    @if (session('error'))
        <x-ui.alert variant="error" message="{{ session('error') }}" />
    @endif
    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_300px] xl:gap-6 2xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="min-w-0 space-y-4">
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-4 sm:p-5 dark:border-gray-800">
                    <div class="min-w-0 flex-1 basis-64">
                        <h1 class="text-base leading-6 font-semibold wrap-anywhere text-gray-900 dark:text-white">
                            <span class="font-mono text-sm">#{{ $ticket->request_id }}</span> &middot; {{ $ticket->display_subject }}
                        </h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <x-ui.badge :color="$ticket->status?->color ?? 'primary'" variant="light" size="sm">{{ $ticket->status?->name ?? 'Open' }}</x-ui.badge>
                            @if($ticket->priority)
                                <x-ui.badge :color="$ticket->priority->color ?? 'secondary'" variant="light" size="sm" lucideIcon="flag">{{ $ticket->priority->name }}</x-ui.badge>
                            @endif
                            @if($ticket->status?->is_closed)
                                <x-ui.badge :color="$slaBreached ? 'danger' : 'success'" variant="light" size="sm" :lucideIcon="$slaBreached ? 'alert-circle' : 'circle-check'">{{ $slaBreached ? 'SLA Breached' : 'SLA Fulfilled' }}</x-ui.badge>
                            @elseif($ticket->status?->is_paused)
                                <x-ui.badge color="secondary" variant="light" size="sm" lucideIcon="pause-circle">SLA Paused</x-ui.badge>
                            @else
                                <x-ui.badge :color="$isSlaOverdue ? 'danger' : 'success'" variant="light" size="sm" :lucideIcon="$isSlaOverdue ? 'alert-circle' : 'clock'">{{ $isSlaOverdue ? 'SLA Overdue' : 'SLA On Track' }}</x-ui.badge>
                            @endif
                        </div>
                    </div>
                    <nav aria-label="Ticket navigation" class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400">
                        <span class="mr-1 tabular-nums">{{ $navigation->newer + 1 }} of {{ $navigation->total }}</span>
                        @foreach(['previous_id' => ['Previous ticket', 'chevron-left'], 'next_id' => ['Next ticket', 'chevron-right']] as $field => [$label, $icon])
                            @if($navigation->$field)
                                <a href="{{ route('tickets.show', $navigation->$field) }}" aria-label="{{ $label }}" title="{{ $label }}" class="grid size-8 place-items-center rounded-lg border border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">
                                    <i data-lucide="{{ $icon }}" class="size-4"></i>
                                </a>
                            @else
                                <button type="button" aria-label="{{ $label }}" disabled class="grid size-8 place-items-center rounded-lg border border-gray-200 opacity-40 dark:border-gray-700">
                                    <i data-lucide="{{ $icon }}" class="size-4"></i>
                                </button>
                            @endif
                        @endforeach
                    </nav>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @include('pages.tickets._message', [
                        'sender' => $ticket->requesterUser, 'name' => $requester, 'role' => 'Requester',
                        'internal' => false, 'date' => $ticket->created_at, 'body' => $ticket->problem_description,
                        'attachments' => $ticket->attachments,
                    ])
                    @foreach($ticket->comments as $comment)
                        @include('pages.tickets._message', [
                            'sender' => $comment->user, 'name' => $comment->user?->name ?? 'Former user',
                            'role' => $comment->user_id === $ticket->requester_user_id ? 'Requester' : 'Support',
                            'internal' => $comment->is_internal, 'date' => $comment->created_at,
                            'body' => $comment->body, 'attachments' => $comment->attachments,
                        ])
                    @endforeach
                    @include('pages.tickets._reply')
                </div>
            </section>
            <!-- Resolution & Internal Notes / Lessons Learned (LL) -->
            @if($ticket->resolution_notes || ($isStaff && $ticket->internal_notes))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/20 p-4 shadow-sm dark:border-emerald-900/30 dark:bg-emerald-950/10 space-y-3">
                    @if($ticket->resolution_notes)
                        <div>
                            <div class="flex items-center gap-1.5 mb-1.5">
                                <i data-lucide="book-open-check" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                                    Resolution & Lessons Learned (LL)
                                </h4>
                            </div>
                            <div class="whitespace-pre-wrap text-xs text-gray-800 dark:text-gray-200 bg-white p-3.5 rounded-lg border border-emerald-100 dark:bg-gray-900 dark:border-emerald-900/30 shadow-2xs">
                                {{ $ticket->resolution_notes }}
                            </div>
                        </div>
                    @endif
                    @if($isStaff && $ticket->internal_notes)
                        <div class="{{ $ticket->resolution_notes ? 'pt-2 border-t border-emerald-100 dark:border-emerald-900/20' : '' }}">
                            <div class="flex items-center gap-1.5 mb-1 text-amber-600 dark:text-amber-400">
                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                <h4 class="text-[11px] font-semibold uppercase tracking-wider">Internal Notes</h4>
                            </div>
                            <div class="whitespace-pre-wrap text-xs text-gray-700 dark:text-gray-300 bg-amber-50/50 p-3 rounded-lg dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900/20">
                                {{ $ticket->internal_notes }}
                            </div>
                        </div>
                    @endif
                </div>
            @endif
            <details class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <summary class="cursor-pointer text-sm font-semibold text-gray-800 dark:text-gray-200">Audit Timeline ({{ $ticket->histories->count() }})</summary>
                <div class="mt-4">
                    <div class="relative pl-6 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-gray-200 dark:before:bg-gray-800 space-y-3">
                        @forelse($ticket->histories->sortByDesc('id') as $history)
                            @php
                                $dotColor = match($history->action) {
                                    'Status Updated' => 'bg-emerald-500',
                                    'Ticket Claimed' => 'bg-brand-500',
                                    'Created Ticket' => 'bg-blue-500',
                                    'Comment Added'  => 'bg-purple-500',
                                    'Updated Ticket' => 'bg-amber-500',
                                    default          => 'bg-gray-400'
                                };
                            @endphp
                            <div class="relative">
                                <span class="absolute -left-6 top-1.5 h-2.5 w-2.5 rounded-full {{ $dotColor }} ring-4 ring-white dark:ring-gray-900"></span>
                                <div class="rounded-lg border border-gray-100 bg-gray-50/50 p-2.5 dark:border-gray-800 dark:bg-gray-950">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-gray-900 dark:text-white">{{ $history->action ?? 'Event' }}</span>
                                            @if($history->user)
                                                <span class="text-gray-500 text-[11px]">by {{ $history->user->name }}</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-gray-400 font-mono">{{ $history->created_at->format('d M Y H:i') }}</span>
                                    </div>
                                    <p class="text-xs text-gray-700 dark:text-gray-300">{{ $history->description }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-center text-xs text-gray-400 py-3">No history events recorded.</p>
                        @endforelse
                    </div>
                </div>
            </details>
        </div>

        <aside class="min-w-0 space-y-4">
            <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h2 class="border-b border-gray-100 p-4 text-base font-semibold text-gray-900 dark:border-gray-800 dark:text-white">Ticket Details</h2>
                <dl class="divide-y divide-gray-100 px-4 py-1 text-xs dark:divide-gray-800">
                    @foreach([
                        'Requester' => $requester,
                        'Email' => $ticket->requester_email ?: $ticket->requesterUser?->email,
                        'Company' => $ticket->requesterCompany?->name,
                        'Department' => $ticket->requesterDepartment?->name,
                        'Ticket ID' => $ticket->request_id,
                        'Category' => $ticket->ticketCategory?->name,
                        'Created' => $ticket->created_at?->format('d M Y, H:i'),
                        'Assigned to' => $ticket->assignedTo?->name ?? 'Unassigned',
                        'SLA due' => $ticket->status?->is_closed ? null : $ticket->sla_due_at?->format('d M Y, H:i'),
                        'First response' => $ticket->response_time_minutes !== null ? $ticket->response_time_minutes.' min' : 'Pending',
                        'Resolution time' => $ticket->resolution_time_hours !== null ? $ticket->resolution_time_hours.' hrs' : 'In progress',
                        'Estimated hours' => $ticket->estimated_hours,
                        'Actual hours' => $ticket->actual_hours,
                    ] as $label => $value)
                        @if(filled($value))
                            <div class="flex justify-between gap-3 py-2.5">
                                <dt class="shrink-0 text-gray-600 dark:text-gray-400">{{ $label }}</dt>
                                <dd @class(['text-right font-medium wrap-anywhere text-gray-900 dark:text-gray-200', 'font-mono' => $label === 'Ticket ID'])>{{ $value }}</dd>
                            </div>
                        @endif
                    @endforeach
                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <dt class="text-gray-600 dark:text-gray-400">Status</dt>
                        <dd><x-ui.badge :color="$ticket->status?->color ?? 'primary'" variant="light" size="sm">{{ $ticket->status?->name ?? 'Open' }}</x-ui.badge></dd>
                    </div>
                </dl>
                @if($isStaff || ($ticket->requester_user_id === auth()->id() && !$ticket->status?->is_closed))
                    <div class="flex flex-wrap gap-2 border-t border-gray-100 p-4 dark:border-gray-800">
                        @if($isStaff && (!$ticket->assigned_to_id || $ticket->assigned_to_id !== auth()->id()))
                            <form action="{{ route('tickets.take', $ticket) }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-brand-50 px-3.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-800 dark:bg-brand-950/40 dark:text-brand-300 transition">
                                    <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                                    Take Ticket
                                </button>
                            </form>
                        @endif
                        @if($isStaff && isset($projects) && $projects->count() > 0)
                            <button type="button" @click="openProjectModal = true" class="inline-flex items-center gap-1.5 rounded-lg border border-purple-200 bg-purple-50 px-3.5 py-1.5 text-xs font-semibold text-purple-700 hover:bg-purple-100 dark:border-purple-800 dark:bg-purple-950/40 dark:text-purple-300 transition">
                                <i data-lucide="layout" class="w-3.5 h-3.5"></i>
                                Add to Project Task
                            </button>
                        @endif
                        @if($isStaff)
                            <button type="button" @click="statusModalOpen = true" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-brand-600 transition-colors">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                Update Status
                            </button>
                        @endif
                        @if($isStaff || ($ticket->requester_user_id === auth()->id() && !$ticket->status?->is_closed))
                            <a href="{{ route('tickets.edit', $ticket) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 transition-colors">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                Edit Issue
                            </a>
                        @endif
                    </div>
                @endif
            </section>
            <!-- Assetika ITAM Integration -->
            @if($ticket->asset)
                @php
                    $assetHolder = $ticket->asset->currentCheckout?->checkedOutToUser?->name ?? $ticket->asset->assignedToUser?->name;
                    $assetDept = $ticket->asset->department?->name;
                @endphp
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-400">Linked IT Asset</h3>
                        <a href="{{ route('assets.show', $ticket->asset_id) }}" class="text-brand-600 font-semibold hover:underline">View Asset</a>
                    </div>
                    <div class="p-2.5 bg-brand-50/50 rounded-lg dark:bg-brand-950/30 space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-brand-700 dark:text-brand-300 font-mono">{{ $ticket->asset->asset_tag }}</span>
                            @if($ticket->asset->status)
                                <x-ui.badge :color="$ticket->asset->status->color" variant="light" size="sm" :featherIcon="$ticket->asset->status->icon">
                                    {{ $ticket->asset->status->name }}
                                </x-ui.badge>
                            @endif
                        </div>
                        <p class="text-gray-900 dark:text-white font-semibold text-xs">{{ $ticket->asset->device_name ?? $ticket->asset->name }}</p>
                        <p class="text-gray-500 text-[11px]">S/N: {{ $ticket->asset->serial_number ?? '-' }}</p>
                        @if($assetHolder)
                            <p class="text-gray-700 dark:text-gray-300 pt-1 border-t border-brand-100 dark:border-brand-900/30 text-[11px]">
                                <span class="text-gray-400">User / Holder:</span> <span class="font-semibold text-gray-800 dark:text-white">{{ $assetHolder }}</span> {{ $assetDept ? '('.$assetDept.')' : '' }}
                            </p>
                        @endif
                    </div>
                </div>
            @endif
        </aside>
    </div>

    @if($isStaff)
    <!-- Modal: Quick Update Ticket Status -->
    <div x-show="statusModalOpen" x-cloak
        class="fixed inset-0 z-[100000] flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4">
        <div @click.away="statusModalOpen = false"
            x-data="{
                closedIds: {{ json_encode($statuses->where('is_closed')->pluck('id')->map(fn ($id) => (int) $id)->values()) }},
                autoComplete() {
                    const sel = document.getElementById('updateStatusSelect');
                    const isClosed = this.closedIds.includes(parseInt(sel.value));
                    const dateInput = document.getElementById('updateCompletedDate');
                    const timeInput = document.getElementById('updateCompletedTime');
                    if (isClosed) {
                        if (!dateInput.value) dateInput.value = new Date().toISOString().slice(0, 10);
                        if (!timeInput.value) timeInput.value = new Date().toTimeString().slice(0, 5);
                    } else {
                        dateInput.value = '';
                        timeInput.value = '';
                    }
                }
            }"
            class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/10">
                        <i data-lucide="refresh-cw" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Update Ticket Status</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Quick update for <strong>#{{ $ticket->request_id }}</strong> — for full changes use Edit Issue.</p>
                    </div>
                </div>
                <button type="button" @click="statusModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <form action="{{ route('tickets.update-status', $ticket) }}" method="POST" class="mt-4 space-y-4">
                @csrf

                <!-- Ticket Summary Info -->
                @if($ticket->display_subject || $ticket->problem_description)
                    <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                        <div class="flex items-start gap-2.5">
                            <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                                <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-gray-900 dark:text-white line-clamp-1">{{ $ticket->display_subject }}</p>
                                @if($ticket->problem_description)
                                    <p class="mt-1 text-[11px] leading-relaxed text-gray-500 dark:text-gray-400 line-clamp-2">{{ $ticket->problem_description }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                        New Status <span class="text-error-500">*</span>
                    </label>
                    <select id="updateStatusSelect" name="status_id" required @change="autoComplete()"
                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white">
                        @foreach($statuses as $st)
                            <option value="{{ $st->id }}" {{ $ticket->status_id == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                        Resolution Notes
                    </label>
                    <textarea name="resolution_notes" rows="3" placeholder="Describe the resolution or lesson learned..."
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 p-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white">{{ old('resolution_notes', $ticket->resolution_notes) }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                            Completed Date
                        </label>
                        <input type="date" id="updateCompletedDate" name="completed_date" value="{{ old('completed_date', $ticket->completed_date?->format('Y-m-d')) }}"
                            class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                            Completed Time
                        </label>
                        <input type="time" id="updateCompletedTime" name="completed_time" value="{{ old('completed_time', $ticket->completed_time?->format('H:i')) }}"
                            class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                        Actual Hours Spent
                    </label>
                    <input type="number" name="actual_hours" step="0.5" min="0" value="{{ old('actual_hours', $ticket->actual_hours) }}" placeholder="e.g. 2.5"
                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <button type="button" @click="statusModalOpen = false" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 transition">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        <span>Cancel</span>
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-success-500 px-4 py-2 text-xs font-semibold text-white hover:bg-success-600 shadow-sm transition">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Update Status</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @endif

    <!-- Modal Link to Project -->
    @if(isset($projects) && $projects->count() > 0)
        <div x-show="openProjectModal" class="fixed inset-0 z-[99999] flex items-center justify-center overflow-y-auto bg-black/50 backdrop-blur-xs p-4" x-cloak x-data="{ selectedProject: '{{ $projects->first()?->id }}' }">
            <div class="w-full max-w-lg my-auto max-h-[90vh] overflow-y-auto rounded-xl bg-white p-5 shadow-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Convert Ticket to Project Task</h3>
                    <button type="button" @click="openProjectModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form :action="'/projects/' + selectedProject + '/tasks'" method="POST" class="space-y-3.5 text-left">
                    @csrf
                    <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">
                    @if($ticket->asset_id)
                        <input type="hidden" name="asset_id" value="{{ $ticket->asset_id }}">
                    @endif

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Target Project <span class="text-error-500">*</span></label>
                        <select x-model="selectedProject" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200">
                            @foreach($projects as $prj)
                                <option value="{{ $prj->id }}">{{ $prj->code }} - {{ $prj->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Task Title <span class="text-error-500">*</span></label>
                        <input type="text" name="title" value="[Ticket #{{ $ticket->request_id }}] {{ \Illuminate\Support\Str::limit($ticket->problem_description, 80) }}" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"/>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Assign Tech/Staff</label>
                            <select name="assigned_to_id" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200">
                                <option value="">Unassigned</option>
                                <option value="{{ $ticket->assigned_to_id }}" selected>{{ $ticket->assignedTo?->name ?: 'Same as Ticket Assignee' }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Priority</label>
                            <select name="priority" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200">
                                <option value="low">Low</option>
                                <option value="medium" {{ strtolower($ticket->priority?->name) === 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="high" {{ strtolower($ticket->priority?->name) === 'high' ? 'selected' : '' }}>High</option>
                                <option value="urgent" {{ in_array(strtolower($ticket->priority?->name), ['urgent', 'critical']) ? 'selected' : '' }}>Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Task Notes / Details</label>
                        <textarea name="description" rows="3" class="w-full rounded-lg border border-gray-200 bg-gray-50 p-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200">{{ $ticket->problem_description }}</textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="openProjectModal = false" class="rounded-lg border border-gray-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 transition">Cancel</button>
                        <button type="submit" class="rounded-lg bg-brand-500 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-600 transition">Add to Project Task</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
