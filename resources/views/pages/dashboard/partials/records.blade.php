<div class="grid gap-4 lg:grid-cols-2 xl:gap-5">
    <x-dashboard.records title="Recent Asset Checkouts" description="Latest IT asset assignments"
        :columns="['Item', 'Status', 'To User', 'Date']" :has-rows="$recentCheckouts->isNotEmpty()"
        :href="route('assets.index')" action="View All Assets" empty="No recent asset checkouts">
        @foreach($recentCheckouts as $checkout)
            @php($asset = $checkout->asset)
            <tr>
                <td class="asset-identity">
                    @if($asset)
                        <a href="{{ route('assets.show', $asset) }}" class="dashboard-link">{{ $asset->asset_tag ?? $asset->name }}</a>
                        <small>{{ $asset->product?->brand?->name }} {{ $asset->product?->name }}</small>
                    @else
                        Unknown asset
                    @endif
                </td>
                <td data-label="Status">
                    <x-ui.badge :color="$asset?->status?->color ?? 'primary'">{{ $asset?->status?->name ?? 'Deployed' }}</x-ui.badge>
                    @if($checkout->isOverdue())
                        <p class="mt-1 text-xs font-medium text-error-700 dark:text-error-300">Overdue ({{ $checkout->overdueDays() }}d)</p>
                    @elseif($checkout->expected_return_date)
                        <small>Due {{ $checkout->expected_return_date->format('d M') }}</small>
                    @endif
                </td>
                <td data-label="To User">
                    {{ $checkout->checkedOutToUser?->name ?? 'N/A' }}
                    <small>{{ $checkout->checkedOutToUser?->department?->name ?? '—' }}</small>
                </td>
                <td data-label="Date">{{ $checkout->checked_out_at?->format('d M, H:i') ?? '—' }}</td>
            </tr>
        @endforeach
    </x-dashboard.records>

    <x-dashboard.records title="Aging Assets (4+ Years)" description="Hardware for lifecycle review"
        :columns="['Item', 'Status', 'User', 'Acquisition']" :has-rows="$assetsOlderThan4Years->isNotEmpty()"
        :href="route('assets.replacements')" action="View Replacement Planner" empty="No aging assets detected">
        @foreach($assetsOlderThan4Years as $asset)
            @php($assignedUser = $asset->checkedOutToUser ?? $asset->currentCheckout?->checkedOutToUser)
            <tr>
                <td class="asset-identity">
                    <a href="{{ route('assets.show', $asset) }}" class="dashboard-link">{{ $asset->asset_tag ?? $asset->name }}</a>
                    <small>{{ $asset->product?->brand?->name }} {{ $asset->product?->name }}</small>
                </td>
                <td data-label="Status">
                    <x-ui.badge :color="$asset->status?->color ?? 'warning'">{{ $asset->status?->name ?? 'Aged' }}</x-ui.badge>
                </td>
                <td data-label="User">
                    {{ $assignedUser?->name ?? 'Unassigned' }}
                    <small>{{ $assignedUser?->department?->name ?? $asset->department?->name }}</small>
                </td>
                <td data-label="Acquisition">
                    {{ ($asset->purchase_date ?? $asset->release_date ?? $asset->created_at)?->format('d M Y') }}
                </td>
            </tr>
        @endforeach
    </x-dashboard.records>

    <x-dashboard.records title="Installed Component Units" description="Hardware parts attached to assets"
        :columns="['Component', 'Installed Asset', 'Category']" :has-rows="$recentComponentInstallations->isNotEmpty()"
        :href="route('components.index', ['tab' => 'installed'])" action="View All Components" empty="No components installed yet">
        @foreach($recentComponentInstallations as $comp)
            <tr>
                <td class="asset-identity">
                    <a href="{{ route('components.show', $comp) }}" class="dashboard-link">{{ $comp->name }}</a>
                    <small>{{ $comp->component_tag ?? '—' }}</small>
                </td>
                <td data-label="Installed Asset">
                    @if($comp->assignedAsset)
                        <a href="{{ route('assets.show', $comp->assignedAsset) }}" class="dashboard-link">{{ $comp->assignedAsset->asset_tag }}</a>
                        <small>{{ $comp->assignedAsset->product?->name ?? $comp->assignedAsset->device_name }}</small>
                    @else
                        Unassigned
                    @endif
                </td>
                <td data-label="Category"><x-ui.badge>{{ $comp->category?->name ?? 'Part' }}</x-ui.badge></td>
            </tr>
        @endforeach
    </x-dashboard.records>

    <x-dashboard.records title="Consumable Checkouts" description="Latest dispatches to employees"
        :columns="['Item', 'Qty', 'To User', 'Date']" :has-rows="$recentConsumableCheckouts->isNotEmpty()"
        :href="route('consumables.index')" action="View All Consumables" empty="No recent consumable checkouts">
        @foreach($recentConsumableCheckouts as $item)
            <tr>
                <td class="asset-identity">
                    {{ $item->consumable?->name ?? 'Consumable' }}
                    <small>{{ $item->consumable?->item_number ?? '—' }}</small>
                </td>
                <td data-label="Qty">{{ number_format($item->quantity ?? 1) }} pcs</td>
                <td data-label="To User">
                    {{ $item->checkedOutToUser?->name ?? 'Unknown' }}
                    <small>{{ $item->checkedOutToUser?->department?->name ?? '—' }}</small>
                </td>
                <td data-label="Date">{{ $item->transaction_date?->format('d M, H:i') ?? '—' }}</td>
            </tr>
        @endforeach
    </x-dashboard.records>
</div>
