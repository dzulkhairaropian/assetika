@props(['data', 'years', 'year', 'empty'])

<x-dashboard.timeline title="Acquisition Spend" type="bar" currency :empty="$empty"
    :views="['spend' => ['Acquisition Spend', ['data' => 'Total'], [$year => $data]]]">
    <x-slot:controls>
        @if(count($years) === 1)
            <span class="ui-muted inline-flex items-center gap-2">
                <i data-lucide="calendar" aria-hidden="true"></i> {{ $year }}
            </span>
        @else
            <form method="GET" class="flex items-center gap-2">
                @foreach(request()->only(['status_month', 'status_year', 'category_month', 'category_year']) as $key => $filter)
                    <input type="hidden" name="{{ $key }}" value="{{ $filter }}">
                @endforeach
                <x-ui.input type="select" name="purchase_year" aria-label="Acquisition year" class="w-auto">
                    @foreach($years as $option)
                        <option value="{{ $option }}" @selected($option == $year)>{{ $option }}</option>
                    @endforeach
                </x-ui.input>
                <x-ui.button type="submit" variant="outline" class="w-11" aria-label="Apply acquisition year" title="Apply year">
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </x-ui.button>
            </form>
        @endif
    </x-slot:controls>
</x-dashboard.timeline>
