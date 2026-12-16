@php
    $tone = match ($stockCount->status) {
        'completed' => 'bg-green-50 text-green-800 dark:bg-green-950 dark:text-green-300',
        'in_progress' => 'bg-blue-50 text-blue-800 dark:bg-blue-950 dark:text-blue-300',
        default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    };
@endphp
<span class="inline-flex rounded-full px-2 py-1 text-xs font-medium whitespace-nowrap {{ $tone }}">{{ \App\Models\StockCount::STATUSES[$stockCount->status] }}</span>
