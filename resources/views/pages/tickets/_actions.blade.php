@php
    $menuItem = 'flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-theme-sm font-medium hover:bg-gray-50 dark:hover:bg-white/5';
@endphp
<x-assets.row-actions :tag="'ticket #'.$ticket->request_id">
    <a href="{{ route('tickets.show', $ticket) }}" class="{{ $menuItem }}">
        <i data-lucide="eye" class="size-4" aria-hidden="true"></i> View Details
    </a>
    <a href="{{ route('tickets.show', $ticket) }}#reply" class="{{ $menuItem }}">
        <i data-lucide="reply" class="size-4" aria-hidden="true"></i> Reply
    </a>
    @if($isStaff)
        @php
            $statusData = [
                'url' => route('tickets.update-status', $ticket),
                'key' => $ticket->request_id,
                'subject' => $ticket->display_subject,
                'description' => Str::limit($ticket->problem_description ?? '', 220),
                'status' => $ticket->status_id,
                'notes' => $ticket->resolution_notes,
                'date' => $ticket->completed_date?->format('Y-m-d'),
                'time' => $ticket->completed_time?->format('H:i'),
                'hours' => $ticket->actual_hours,
            ];
        @endphp
        <button type="button" class="{{ $menuItem }}" aria-haspopup="dialog"
                @click="$refs.trigger.focus(); $dispatch('update-ticket-status', @js($statusData))">
            <i data-lucide="refresh-cw" class="size-4" aria-hidden="true"></i> Update Status
        </button>
        @if($ticket->assigned_to_id !== auth()->id())
            <form action="{{ route('tickets.take', $ticket) }}" method="POST">
                @csrf
                <button type="submit" class="{{ $menuItem }}">
                    <i data-lucide="user-check" class="size-4" aria-hidden="true"></i> Take Ticket
                </button>
            </form>
        @endif
    @endif
    @if($isStaff || ($ticket->requester_user_id === auth()->id() && !$ticket->status?->is_closed))
        <a href="{{ route('tickets.edit', $ticket) }}" class="{{ $menuItem }}">
            <i data-lucide="pencil" class="size-4" aria-hidden="true"></i> Edit
        </a>
    @endif
    @if($isStaff)
        <form action="{{ route('tickets.destroy', $ticket) }}" method="POST" onsubmit="return confirm('Delete this ticket?')"
              class="mt-1 border-t border-gray-100 pt-1 dark:border-gray-800">
            @csrf
            @method('DELETE')
            <button type="submit" class="{{ $menuItem }} text-error-700 dark:text-error-300">
                <i data-lucide="trash-2" class="size-4" aria-hidden="true"></i> Delete Ticket
            </button>
        </form>
    @endif
</x-assets.row-actions>
