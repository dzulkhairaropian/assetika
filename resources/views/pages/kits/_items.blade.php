<section class="asset-surface  min-w-0 text-xs text-gray-700 dark:text-gray-300">
    <div class="flex flex-wrap items-center justify-between gap-2 p-4">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Kit Contents <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">({{ $lines->count() }})</span></h2>
        @if($ready)
            <span class="rounded-full bg-green-50 px-2 py-1 font-medium text-green-800 dark:bg-green-950 dark:text-green-300">Ready for checkout</span>
        @else
            <span class="rounded-full bg-amber-50 px-2 py-1 font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-300">Checkout unavailable</span>
        @endif
    </div>
    @foreach($issues as $issue)
        <p class="px-4 pb-3 text-amber-800 dark:text-amber-300">{{ $issue }}</p>
    @endforeach
    @if($lines->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="asset-grid ui-table ui-directory">
                <thead>
                    <tr>
                        <th scope="col">Item</th>
                        <th class="text-right" scope="col">Quantity</th>
                        <th scope="col">Availability</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($lines as $line)
                        <tr class="">
                            <td class="asset-identity font-medium text-gray-900 dark:text-white/90 min-w-40 max-w-xs break-words">
                                <a href="{{ route($line['group'].'.show', $line['item']) }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $line['name'] }}</a>
                                <p class="mt-0.5 text-gray-500 dark:text-gray-400">{{ $line['label'] }}</p>
                            </td>
                            <td class="text-right tabular-nums" data-label="Quantity">{{ $line['qty'] }} {{ $line['group'] === 'licenses' ? Str::plural('seat', $line['qty']) : '' }}</td>
                            <td class="min-w-28 {{ $line['issue'] ? 'text-red-700 dark:text-red-400' : 'text-green-800 dark:text-green-300' }}" data-label="Availability">{{ $line['issue'] ?? 'Available' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
