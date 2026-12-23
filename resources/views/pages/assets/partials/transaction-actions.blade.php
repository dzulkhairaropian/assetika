@if($placement || $asset)
    @php
        $actions = [];
        if ($asset) {
            $actions['View Asset'] = ['monitor', route('assets.show', $asset)];
        }
        if ($placement) {
            $details = route('placements.show', $placement);
            $actions['View Placement'] = ['map-pin', $details];
            if ($placement->active) {
                $actions['Edit Placement'] = ['pencil', route('placements.edit', $placement)];
                $actions['Return or Replace'] = ['arrow-left-right', $details.'#placement-return'];
            }
            $actions['Documents'] = ['files', $details.'#documents'];
            foreach ($placement->tickets as $ticket) {
                $actions['Ticket #'.$ticket->request_id] = ['ticket', route('tickets.show', $ticket)];
            }
        } else {
            if ($checkout->isCurrentlyCheckedOut() && $asset->current_checkout_id == $checkout->id) {
                $actions['Check In'] = ['log-in', route('assets.checkin', $asset)];
            }
            $actions['Edit Handover'] = ['pencil', route('assets.bast.edit', [$asset, $checkout])];
        }
    @endphp
    <x-assets.row-actions :tag="$tx->tag">
        @foreach($actions as $label => [$icon, $url])
            <a href="{{ $url }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-xs font-medium wrap-anywhere text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5">
                <i data-lucide="{{ $icon }}" class="size-4 shrink-0" aria-hidden="true"></i>{{ $label }}
            </a>
        @endforeach
    </x-assets.row-actions>
@else
    <span class="ui-meta">—</span>
@endif
