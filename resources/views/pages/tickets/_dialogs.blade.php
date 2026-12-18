<x-ui.modal label="Export Tickets" @export-tickets.window="open = true" class="max-w-2xl">
    <form method="GET" action="{{ route('tickets.export') }}" @submit="open = false" class="space-y-4 p-4 sm:space-y-5 sm:p-6">
        <div class="pr-12">
            <h2 class="ui-title">Export Tickets</h2>
            <p class="ui-muted mt-1 wrap-anywhere">
                Export all pages from {{ $tabLabels[$currentTab ?? 'total'][0] ?? 'this view' }}@if(request()->filled('search')) matching “{{ request('search') }}”@endif.
            </p>
        </div>
        @if($currentTab)<input type="hidden" name="tab" value="{{ $currentTab }}">@endif
        @if(request()->filled('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 sm:gap-4">
            @include('pages.tickets._filters')
            <label class="asset-field sm:col-span-2">
                Created by
                <select name="created_by_id" class="asset-input">
                    <option value="">All users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" @selected(request('created_by_id') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
            <x-ui.button variant="outline" @click="open = false">Cancel</x-ui.button>
            <x-ui.button type="submit"><i data-lucide="download" class="size-4" aria-hidden="true"></i> Export Excel</x-ui.button>
        </div>
    </form>
</x-ui.modal>

@php
    $closedIds = $statuses->where('is_closed', true)->pluck('id')->map(fn ($id) => (int) $id)->values();
@endphp
<div x-data="{
    ticket: {},
    closedIds: @js($closedIds),
    updateCompletion(status) {
        if (this.closedIds.includes(Number(status))) {
            const now = new Date();
            this.ticket.date ||= new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            this.ticket.time ||= now.toTimeString().slice(0, 5);
        } else {
            this.ticket.date = '';
            this.ticket.time = '';
        }
    }
}">
    <x-ui.modal label="Update Status" @update-ticket-status.window="ticket = $event.detail; open = true" class="max-w-lg">
        <form method="POST" :action="ticket.url" class="space-y-4 p-5 sm:p-6">
            @csrf
            <div class="pr-12">
                <h2 class="ui-title">Update Status</h2>
                <p class="mt-1 font-mono text-theme-xs text-brand-600 dark:text-brand-400" x-text="'#' + ticket.key"></p>
            </div>
            <div class="rounded-lg bg-gray-50 p-3 wrap-anywhere dark:bg-white/5">
                <p class="text-theme-sm font-medium" x-text="ticket.subject"></p>
                <p class="ui-muted mt-1 line-clamp-2" x-show="ticket.description" x-text="ticket.description"></p>
            </div>
            <label class="asset-field">
                New status
                <select name="status_id" required class="asset-input" x-model="ticket.status" @change="updateCompletion($el.value)">
                    <option value="">Select a status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->id }}">{{ $status->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="asset-field">
                Resolution notes
                <textarea name="resolution_notes" rows="3" class="asset-input" x-model="ticket.notes" placeholder="Describe the fix or next steps"></textarea>
            </label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="asset-field">
                    Completed date
                    <input type="date" name="completed_date" class="asset-input min-w-0" x-model="ticket.date">
                </label>
                <label class="asset-field">
                    Completed time
                    <input type="time" name="completed_time" class="asset-input min-w-0" x-model="ticket.time">
                </label>
            </div>
            <label class="asset-field">
                Actual hours spent
                <input type="number" name="actual_hours" step="0.01" min="0" class="asset-input" x-model="ticket.hours" placeholder="e.g. 1.5">
            </label>
            <div class="flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                <x-ui.button variant="outline" @click="open = false">Cancel</x-ui.button>
                <x-ui.button type="submit">Apply Status</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
