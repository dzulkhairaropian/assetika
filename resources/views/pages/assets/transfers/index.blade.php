@extends('layouts.app', ['title' => 'Asset Transfers'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Asset Transfers"
            description="Review asset movements between companies and departments, including pending approvals."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')]]" :navigation="true" />

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null,       'label' => 'All Transfers', 'count' => $summary['total'] ?? 0,    'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'pending',  'label' => 'Pending',       'count' => $summary['pending'] ?? 0,  'badge' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'],
                    ['key' => 'approved', 'label' => 'Approved',      'count' => $summary['approved'] ?? 0, 'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                    ['key' => 'rejected', 'label' => 'Rejected',      'count' => $summary['rejected'] ?? 0, 'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
                ];
            @endphp
            <x-assets.list-toolbar :tabs="$tabs" parameter="status" :current="request('status', request('tab'))"
                placeholder="Search tag, serial, hardware..."
                :filter-keys="['company_id']">
                <x-slot:actions>
                    <a href="{{ route('asset-transfers.create') }}"
                       class="asset-primary">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        Transfer Asset
                    </a>
                </x-slot:actions>
                <div class="min-w-0">
                    <label class="asset-field" for="filter-company_id">Company (Origin / Destination)</label>
                    <select name="company_id" id="filter-company_id" class="asset-input">
                        <option value="">All Companies</option>
                        @foreach($companies as $cmp)
                            <option value="{{ $cmp->id }}" {{ request('company_id') == $cmp->id ? 'selected' : '' }}>{{ $cmp->name }}</option>
                        @endforeach
                    </select>
                </div>
            </x-assets.list-toolbar>
            <div class="lg:overflow-x-auto">
                <table class="asset-grid">
                    <thead>
                        <tr>
                            <th scope="col">Asset & Hardware</th>
                            <th scope="col">From → To</th>
                            <th scope="col">Requested By</th>
                            <th scope="col">Status</th>
                            <th scope="col">Reason / Notes</th>
                            <th scope="col" class="asset-controls">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $transfer)
                            <tr class="transition-colors hover:bg-gray-50/80 dark:hover:bg-white/[0.03]">
                                {{-- Asset Info --}}
                                <td class="asset-identity lg:whitespace-nowrap">
                                    <div class="flex flex-col">
                                        @if($transfer->asset)
                                            <a href="{{ route('assets.show', $transfer->asset->id) }}" class="font-bold font-mono text-brand-600 hover:text-brand-700 hover:underline dark:text-brand-400">
                                                {{ $transfer->asset->asset_tag }}
                                            </a>
                                            <span class="text-[11px] font-medium text-gray-800 dark:text-gray-200">
                                                {{ optional($transfer->asset->product)->name ?? $transfer->asset->device_name ?? 'Hardware' }}
                                            </span>
                                            <span class="text-[11px] text-gray-400 font-mono">S/N: {{ $transfer->asset->serial_number ?? '-' }}</span>
                                        @else
                                            <span class="text-gray-400 italic">Deleted Asset</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Transfer Route --}}
                                <td class="asset-wide" data-label="From → To">
                                    <div class="flex items-center gap-2">
                                        <div class="flex flex-col min-w-[110px]">
                                            <span class="text-[11px] uppercase font-semibold text-gray-400">From</span>
                                            <span class="font-medium text-gray-800 dark:text-gray-200">{{ $transfer->fromCompany->name ?? '-' }}</span>
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $transfer->fromDepartment->name ?? '-' }}</span>
                                            @if($transfer->fromLocation)
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $transfer->fromLocation->name }}</span>
                                            @endif
                                        </div>

                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-gray-400 shrink-0"></i>

                                        <div class="flex flex-col min-w-[110px]">
                                            <span class="text-[11px] uppercase font-semibold text-brand-500">To</span>
                                            <span class="font-bold text-gray-900 dark:text-white">{{ $transfer->toCompany->name ?? '-' }}</span>
                                            <span class="text-[11px] text-gray-600 dark:text-gray-300">{{ $transfer->toDepartment->name ?? '-' }}</span>
                                            @if($transfer->toLocation)
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $transfer->toLocation->name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Requested By --}}
                                <td class="lg:whitespace-nowrap" data-label="Requested by">
                                    <div class="flex flex-col">
                                        <span class="font-medium text-gray-900 dark:text-white">{{ $transfer->requestedBy->name ?? '-' }}</span>
                                        <span class="text-[11px] text-gray-400 font-mono">{{ $transfer->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td class="lg:whitespace-nowrap" data-label="Status">
                                    <div class="flex flex-col gap-0.5">
                                        <div>
                                            @if($transfer->status === 'approved')
                                                <x-ui.badge color="success" variant="light" size="sm">Approved</x-ui.badge>
                                            @elseif($transfer->status === 'rejected')
                                                <x-ui.badge color="danger" variant="light" size="sm">Rejected</x-ui.badge>
                                            @else
                                                <x-ui.badge color="warning" variant="light" size="sm">Pending</x-ui.badge>
                                            @endif
                                        </div>
                                        @if($transfer->approvedBy)
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                                by {{ $transfer->approvedBy->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Reason / Notes --}}
                                <td class="asset-wide lg:max-w-xs" data-label="Reason / notes">
                                    <div class="flex flex-col">
                                        <span class="text-xs text-gray-800 dark:text-gray-200 line-clamp-1" title="{{ $transfer->reason }}">
                                            {{ $transfer->reason ?: '-' }}
                                        </span>
                                        @if($transfer->notes)
                                            <span class="text-[11px] text-gray-400 italic line-clamp-1" title="{{ $transfer->notes }}">
                                                {{ $transfer->notes }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Actions --}}
                                <td class="asset-controls lg:whitespace-nowrap">
                                    @if($transfer->status === 'pending')
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form action="{{ route('asset-transfers.approve', $transfer) }}" method="POST" onsubmit="return confirm('Approve asset transfer and relocate asset?')">
                                                @csrf
                                                <button type="submit" class="asset-primary px-2.5">
                                                    <i data-lucide="check" class="w-3 h-3"></i>
                                                    Approve
                                                </button>
                                            </form>
                                            <form action="{{ route('asset-transfers.reject', $transfer) }}" method="POST" onsubmit="return confirm('Reject asset transfer request?')">
                                                @csrf
                                                <button type="submit" class="asset-action border-error-200 px-2.5 text-error-700 hover:bg-error-50 dark:text-error-400">
                                                    <i data-lucide="x" class="w-3 h-3"></i>
                                                    Reject
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        @if($transfer->asset)
                                            <a href="{{ route('assets.show', $transfer->asset->id) }}"
                                               class="asset-action px-2.5">
                                                <i data-lucide="eye" class="w-3.5 h-3.5 text-gray-400"></i>
                                                View
                                            </a>
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="6" variant="activity" title="No transfers yet"
                                description="Start a transfer to move equipment between locations."
                                action-label="Create Transfer" :action-href="route('asset-transfers.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-common.table-pagination :paginator="$transfers" :sizes="[10, 25, 50, 100]" />
        </div>
    </div>
@endsection
