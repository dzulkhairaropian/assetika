@php
    $actions = [
        ['eye', 'View Details', route('consumables.show', $consumable)],
        ['pencil', 'Edit', route('consumables.edit', $consumable)],
        ['package-plus', 'Restock', route('consumables.restock', $consumable)],
        ['history', 'Transactions', route('consumable-transactions.index', ['consumable_id' => $consumable->id])],
    ];
@endphp
<x-assets.row-actions :tag="$product?->name ?? 'item'">
    @foreach($actions as [$icon, $label, $href])
        <a href="{{ $href }}" class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-theme-sm font-medium hover:bg-gray-50 dark:hover:bg-white/5">
            <i data-lucide="{{ $icon }}" class="size-4" aria-hidden="true"></i> {{ $label }}
        </a>
    @endforeach
</x-assets.row-actions>
