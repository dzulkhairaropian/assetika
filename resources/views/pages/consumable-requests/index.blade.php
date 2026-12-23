@extends('layouts.app', ['title' => $isStaff ? 'Consumable Requests' : 'My Consumable Requests'])

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb :pageTitle="$isStaff ? 'Consumable Requests' : 'My Consumable Requests'" />

    <p class="-mt-3 ui-muted">
        {{ $isStaff ? 'Review and issue consumable stock requests.' : 'Track your consumable requests and fulfillment status.' }}
    </p>

    @if(session('success'))
        <x-ui.alert variant="success" message="{{ session('success') }}" />
    @endif
    @if(session('error'))
        <x-ui.alert variant="error" message="{{ session('error') }}" />
    @endif

    <div class="asset-surface">
        @php
            $tabs = [
                ['key' => null, 'label' => 'All Requests', 'count' => $summary['total'], 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                ['key' => 'pending', 'label' => 'Pending', 'count' => $summary['pending'], 'badge' => 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-500'],
                ['key' => 'approved', 'label' => 'Approved', 'count' => $summary['approved'], 'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                ['key' => 'completed', 'label' => 'Completed', 'count' => $summary['completed'], 'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                ['key' => 'rejected', 'label' => 'Rejected', 'count' => $summary['rejected'], 'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
            ];
        @endphp
        <x-assets.list-toolbar placeholder="Search request #, requester"
            :tabs="$tabs" :current="request('status')" parameter="status">
            <x-slot:actions>
                <a href="{{ route('requestable-assets.catalog', ['type' => 'consumable']) }}" class="asset-primary"><i data-lucide="layout-grid" class="size-4" aria-hidden="true"></i>Request Catalog</a>
            </x-slot:actions>
        </x-assets.list-toolbar>

        <div class="max-w-full overflow-x-auto">
            <table class="asset-grid ui-table ui-directory">
                <thead>
                    <tr>
                        <th scope="col">
                            <div class="flex items-center">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Request #</p>
                            </div>
                        </th>
                        @if($isStaff)
                        <th scope="col">
                            <div class="flex items-center">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Requester / Dept</p>
                            </div>
                        </th>
                        @endif
                        <th scope="col">
                            <div class="flex items-center">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Requested Items</p>
                            </div>
                        </th>
                        <th scope="col">
                            <div class="flex items-center">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
                            </div>
                        </th>
                        <th scope="col">
                            <div class="flex items-center">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Date</p>
                            </div>
                        </th>
                        <th scope="col">
                            <div class="flex items-center justify-end">
                                <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">{{ $isStaff ? 'Action' : 'Processed By' }}</p>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/[0.05]">
                    @forelse($requests as $req)
                        <tr class="border-b border-gray-100 dark:border-white/[0.05] hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="asset-identity font-medium text-gray-900 dark:text-white/90 font-mono font-semibold text-brand-600 dark:text-brand-400">
                                {{ $req->request_number }}
                            </td>
                            @if($isStaff)
                            <td data-label="Requester / Dept">
                                <div class="flex flex-col">
                                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $req->requester->name ?? 'Unknown' }}</span>
                                    <span class="text-xs text-gray-400">{{ $req->department->name ?? '-' }}</span>
                                </div>
                            </td>
                            @endif
                            <td class="asset-wide" data-label="Requested Items">
                                <div class="flex flex-col gap-1">
                                    @foreach($req->items as $item)
                                        @php $available = $item->consumable?->quantity ?? 0; @endphp
                                        <span class="text-xs text-gray-700 dark:text-gray-300">
                                            {{ $item->consumable?->product?->name ?? 'Item' }}
                                            <strong class="text-brand-600 dark:text-brand-400">×{{ $item->quantity_requested }}</strong>
                                            @if((is_object($req->status) ? $req->status->value : $req->status) === 'pending')
                                                <span class="ml-1 {{ $available < $item->quantity_requested ? 'font-medium text-amber-700 dark:text-amber-400' : 'text-gray-500 dark:text-gray-400' }}">({{ $available }} in stock)</span>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td data-label="Status">
                                @php
                                    $isEnum = $req->status instanceof \App\Enums\ConsumableRequestStatus;
                                    $statusLabel = $isEnum ? $req->status->getLabel() : ucfirst($req->status);
                                    $color = $isEnum ? $req->status->getColor() : match((string)$req->status) {
                                        'approved' => 'primary',
                                        'completed' => 'success',
                                        'rejected' => 'danger',
                                        default => 'warning',
                                    };
                                    $icon = $isEnum ? $req->status->getIcon() : match((string)$req->status) {
                                        'approved' => 'thumbs-up',
                                        'completed' => 'check',
                                        'rejected' => 'x',
                                        default => 'clock',
                                    };
                                @endphp
                                <x-ui.badge :color="$color" variant="light" size="sm" :featherIcon="$icon">{{ $statusLabel }}</x-ui.badge>
                            </td>
                            <td class="text-gray-500 dark:text-gray-400" data-label="Date">
                                {{ $req->requested_at?->format('d M Y, H:i') ?? '-' }}
                            </td>
                            <td class="asset-wide ui-directory-actions text-right">
                                @php
                                    $st = is_object($req->status) ? $req->status->value : $req->status;
                                @endphp
                                @if($isStaff && $st === 'pending')
                                    <form action="{{ route('consumable-requests.process', $req) }}" method="POST" class="inline-flex items-center gap-2">
                                        @csrf
                                        <button name="action" value="approve" type="submit" onclick="return confirm('Approve and issue available stock for this request?')"
                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-600">
                                            <i data-lucide="circle-check" class="w-3.5 h-3.5"></i> Approve
                                        </button>
                                        <button name="action" value="reject" type="submit"
                                            class="inline-flex items-center gap-1 rounded-lg bg-error-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-error-600">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i> Reject
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $req->processedBy?->name ?? ($st === 'pending' ? 'Awaiting review' : 'System') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :columns="$isStaff ? 6 : 5" variant="activity" title="No consumable requests"
                            description="Stock requests will appear here when submitted."
                            action-label="Request an Item" :action-href="route('requestable-assets.catalog', ['type' => 'consumable'])" />
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        <x-common.table-pagination :paginator="$requests" :sizes="[10, 25, 50, 100]" />
    </div>
</div>
@endsection
