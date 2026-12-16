<section aria-label="Custody timeline" class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
    <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-800">
        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">Custody timeline</h4>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Component changes and approved asset transfers.</p>
    </div>
    @forelse($events as $event)
        <div class="flex gap-3 border-b border-gray-100 px-4 py-3 last:border-0 dark:border-gray-800">
            <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $event->event_type === 'component_removed' ? 'bg-amber-500' : 'bg-brand-500' }}" aria-hidden="true"></span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <p class="text-xs font-semibold text-gray-900 dark:text-white">
                        {{ match($event->event_type) { 'component_installed' => 'Component installed', 'component_removed' => 'Component removed', 'asset_transferred' => 'Asset transferred', default => 'Custody updated' } }}
                    </p>
                    <time datetime="{{ $event->occurred_at->toIso8601String() }}" class="text-[11px] tabular-nums text-gray-500 dark:text-gray-400">{{ $event->occurred_at->format('d M Y, H:i') }}</time>
                </div>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                    @if(($showComponent ?? false) && $event->component)
                        <a class="font-semibold text-brand-600 hover:underline dark:text-brand-400" href="{{ route('components.show', $event->component) }}">{{ $event->component->component_tag }}</a>
                        <span aria-hidden="true"> · </span>
                    @endif
                    @if($showAsset ?? false)
                        @if($event->asset)
                            <a class="font-semibold text-brand-600 hover:underline dark:text-brand-400" href="{{ route('assets.show', $event->asset) }}">{{ $event->asset->asset_tag }}</a>
                        @else
                            Unavailable asset
                        @endif
                        <span aria-hidden="true"> · </span>
                    @endif
                    @if($event->transfer)
                        {{ $event->transfer->fromDepartment?->name ?? 'Unassigned' }} / {{ $event->transfer->fromLocation?->name ?? 'Unassigned' }} → {{ $event->transfer->toDepartment?->name ?? 'Unassigned' }} / {{ $event->transfer->toLocation?->name ?? 'Unassigned' }}
                    @else
                        Custodian: {{ $event->custodian?->name ?? 'Unassigned' }}
                    @endif
                </p>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">By {{ $event->actor?->name ?? 'Former user' }}@if($event->notes) · {{ $event->notes }}@endif</p>
            </div>
        </div>
    @empty
        <p class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">No custody events recorded yet.</p>
    @endforelse
</section>
