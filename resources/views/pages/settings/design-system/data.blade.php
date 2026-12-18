@php
    $examples = collect([
        ['DB/NB/261215/001', 'ThinkPad T14', 'Finance', 'Deployed', 'primary'],
        ['DB/MON/261210/002', 'UltraSharp U2422H', 'Marketing', 'Ready', 'success'],
        ['DB/NB/261201/003', 'EliteBook 840', 'Operations', 'Service', 'warning'],
        ['DB/KB/261118/004', 'MX Keys Mini', 'IT', 'Ready', 'success'],
        ['DB/NB/261103/005', 'MacBook Air', 'Finance', 'On loan', 'info'],
        ['DB/PC/261001/006', 'OptiPlex 7010', 'Operations', 'Retired', 'secondary'],
    ]);
    $sizes = [3, 5, 10];
    $size = request()->integer('per_page');
    $size = in_array($size, $sizes, true) ? $size : $sizes[0];
    $page = min(max(1, request()->integer('page', 1)), (int) ceil($examples->count() / $size));
    $sample = new \Illuminate\Pagination\LengthAwarePaginator(
        $examples->forPage($page, $size), $examples->count(), $size, $page,
        ['path' => route('settings.design-system'), 'query' => ['section' => 'data', 'per_page' => $size]]
    );
@endphp

<section class="ui-panel overflow-hidden">
    <div class="ui-panel-body">
        <h2 class="ui-title">Inventory table</h2>
        <p class="ui-muted mt-1">Sample records for testing status badges, pagination, and mobile layouts.</p>
    </div>
    <x-ui.table caption="Sample inventory" :columns="['Asset tag', 'Model', 'Department', 'Status']">
        @foreach($sample as [$tag, $model, $department, $status, $color])
            <tr>
                <td class="asset-identity font-mono text-theme-xs font-medium">{{ $tag }}</td>
                <td data-label="Model" class="font-medium">{{ $model }}</td>
                <td data-label="Department">{{ $department }}</td>
                <td data-label="Status"><x-ui.badge :color="$color">{{ $status }}</x-ui.badge></td>
            </tr>
        @endforeach
    </x-ui.table>
    <x-common.table-pagination :paginator="$sample" :sizes="$sizes" />
</section>

<section class="ui-panel ui-panel-body" x-data="{ state: 'records' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="ui-title">Empty states</h2>
        <div class="asset-tabs" role="group" aria-label="Choose an empty state">
            @foreach(['records' => 'Records', 'people' => 'People', 'activity' => 'Activity', 'search' => 'Search'] as $key => $label)
                <button type="button" @click="state = '{{ $key }}'" :aria-pressed="state === '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    @foreach([
        'records' => ['No assets yet', 'Your inventory will appear here.'],
        'people' => ['No users assigned', 'Assigned employees will appear here.'],
        'activity' => ['No recent checkouts', 'Checkout history will appear here.'],
        'search' => ['No matching results', 'Try a different asset tag or serial number.'],
    ] as $key => [$title, $description])
        <div x-show="state === '{{ $key }}'" x-cloak>
            <x-empty-state :filterable="false" :variant="$key" :title="$title" :description="$description" />
        </div>
    @endforeach
</section>
