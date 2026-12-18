@props(['caption', 'columns', 'compact' => false])

<table {{ $attributes->class(['asset-grid ui-table', 'lg:[&_:is(th,td)]:px-6 lg:[&_:is(th,td)]:py-3.5' => !$compact]) }}>
    <caption class="sr-only">{{ $caption }}</caption>
    <thead class="sticky top-0 z-1">
        <tr>
            @foreach($columns as $column)
                <th scope="col">{{ $column }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>{{ $slot }}</tbody>
</table>
