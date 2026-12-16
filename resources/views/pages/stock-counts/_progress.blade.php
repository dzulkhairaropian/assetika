<div class="min-w-32 space-y-1 text-xs tabular-nums">
    <div class="flex items-center justify-between gap-2">
        <span>{{ $stockCount->verified_count }} / {{ $stockCount->items_count }}</span>
        <span class="text-gray-500 dark:text-gray-400">{{ $stockCount->items_count ? floor(100 * $stockCount->verified_count / $stockCount->items_count) : 0 }}%</span>
    </div>
    <progress class="block h-1.5 w-full overflow-hidden rounded-full accent-brand-600" aria-label="Verified assets" value="{{ $stockCount->verified_count }}" max="{{ max(1, $stockCount->items_count) }}"></progress>
</div>
