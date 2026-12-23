@extends('layouts.app', ['title' => $isStaff ? 'Asset Requests' : 'My Asset Requests'])

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb :pageTitle="$isStaff ? 'Asset Requests' : 'My Asset Requests'" />

    <p class="-mt-3 ui-muted">
        {{ $isStaff ? 'Review and process equipment requests across the organization.' : 'Track your equipment requests and their approval status.' }}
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
                ['key' => null, 'label' => 'All Requests', 'count' => $requestSummary['total'], 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                ['key' => 'pending', 'label' => 'Pending', 'count' => $requestSummary['pending'], 'badge' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400'],
                ['key' => 'hardware', 'label' => 'Hardware', 'count' => $requestSummary['hardware'], 'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                ['key' => 'consumable','label' => 'Consumables', 'count' => $requestSummary['consumable'], 'badge' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'],
                ['key' => 'license', 'label' => 'Licenses', 'count' => $requestSummary['license'], 'badge' => 'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-400'],
            ];
        @endphp
        <x-assets.list-toolbar placeholder="Search requester or item"
            :tabs="$tabs" :current="request('tab')" :filter-keys="['status']">
            <x-slot:actions>
                <a href="{{ route('requestable-assets.catalog') }}" class="asset-primary"><i data-lucide="layout-grid" class="size-4" aria-hidden="true"></i>Request Catalog</a>
            </x-slot:actions>
            <label class="asset-field">Status
                <select name="status" class="asset-input">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </label>
        </x-assets.list-toolbar>

        <div class="max-w-full overflow-x-auto">
            <table class="asset-grid ui-table ui-directory">
                <thead>
                    <tr>
                        @if($isStaff)
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Requester</th>
                        @endif
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Requested Item</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Status</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Date Requested</th>
                        <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">{{ $isStaff ? 'Action' : 'Processed By' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($requests as $r)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            @if($isStaff)
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 dark:text-white">{{ $r->user?->name ?? 'Unknown User' }}</td>
                            @endif
                            <td data-label="Requested Item">
                                <div class="flex flex-col">
                                    <span class="font-medium text-gray-800 dark:text-gray-200">{{ $r->requestable_name }}</span>
                                    <span class="ui-meta">Type: {{ $r->requestable_type_label }}</span>
                                </div>
                            </td>
                            <td data-label="Status">
                                <x-ui.badge :color="$r->status_badge_color" variant="light" size="sm" :featherIcon="$r->status_badge_icon">{{ ucfirst($r->status) }}</x-ui.badge>
                            </td>
                            <td class="text-gray-500 dark:text-gray-400" data-label="Date Requested">
                                {{ $r->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="asset-wide ui-directory-actions text-end">
                                @if($isStaff && $r->status === 'pending')
                                    <form action="{{ route('asset-requests.process', $r) }}" method="POST" class="inline-flex items-center gap-1.5 justify-end">
                                        @csrf
                                        <button name="action" value="approve" type="submit"
                                            class="inline-flex items-center gap-1 rounded-lg bg-green-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-green-700 transition">
                                            <i data-lucide="circle-check" class="w-3 h-3"></i> Approve
                                        </button>
                                        <button name="action" value="reject" type="submit"
                                            class="inline-flex items-center gap-1 rounded-lg bg-red-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-red-700 transition">
                                            <i data-lucide="x" class="w-3 h-3"></i> Reject
                                        </button>
                                    </form>
                                @else
                                    <span class="text-theme-xs text-gray-500 dark:text-gray-400">{{ $r->processedBy?->name ?? ($r->status === 'pending' ? 'Awaiting review' : 'System') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :columns="$isStaff ? 5 : 4" variant="activity" title="No asset requests"
                            description="Submitted requests and their approval status will appear here."
                            action-label="Request an Item" :action-href="route('requestable-assets.catalog')" />
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        <x-common.table-pagination :paginator="$requests" />
    </div>
</div>
@endsection
