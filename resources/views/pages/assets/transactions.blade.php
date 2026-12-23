@extends('layouts.app', ['title' => 'Transactions History'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Transactions History"
            description="Track employee checkouts, customer placements, replacements and returns."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')]]" :navigation="true" />

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null,       'label' => 'All Transactions',  'count' => $summary['total'] ?? 0,    'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'active',   'label' => 'Active',  'count' => $summary['active'] ?? 0,   'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                    ['key' => 'customer', 'label' => 'Customer Placements', 'count' => $summary['customer'], 'badge' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300'],
                    ['key' => 'overdue',  'label' => 'Overdue Loans',     'count' => $summary['overdue'] ?? 0,  'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
                    ['key' => 'returned', 'label' => 'Returned',          'count' => $summary['returned'] ?? 0, 'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                    ['key' => 'today',    'label' => 'Today',             'count' => $summary['today'] ?? 0,    'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                ];
            @endphp
            <x-assets.list-toolbar :tabs="$tabs" :current="request('tab')"
                placeholder="Search asset, recipient, customer or document"
                :filter-keys="['type', 'date_type', 'start_date', 'end_date', 'from_date', 'to_date', 'department_id']">
                <x-slot:actions>
                    <a href="{{ route('assets.loan-form.download') }}" class="asset-action">
                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-brand-500"></i>
                        Download Loan Form
                    </a>
                    <a href="{{ route('asset-transactions.export', request()->query()) }}" class="asset-action">
                        <i data-lucide="download" class="w-3.5 h-3.5 text-gray-500"></i>
                        Export Excel
                    </a>
                </x-slot:actions>
                <div class="min-w-0">
                    <label class="asset-field" for="filter-type">Transaction Status</label>
                    <select name="type" id="filter-type" class="asset-input">
                        <option value="">All Transactions</option>
                        <option value="active" {{ request('type') == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="returned" {{ request('type') == 'returned' ? 'selected' : '' }}>Returned</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="asset-field" for="filter-date_type">Date Filter Basis</label>
                    <select name="date_type" id="filter-date_type" class="asset-input">
                        <option value="both" {{ request('date_type', 'both') === 'both' ? 'selected' : '' }}>Checkout, placement or return</option>
                        <option value="out_date" {{ request('date_type') === 'out_date' ? 'selected' : '' }}>Checkout or placement only</option>
                        <option value="in_date" {{ request('date_type') === 'in_date' ? 'selected' : '' }}>Return only</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="asset-field" for="filter-start_date">Start Date</label>
                    <input type="date" name="start_date" id="filter-start_date" value="{{ request('start_date', request('from_date')) }}"
                        class="asset-input">
                </div>

                <div class="min-w-0">
                    <label class="asset-field" for="filter-end_date">End Date</label>
                    <input type="date" name="end_date" id="filter-end_date" value="{{ request('end_date', request('to_date')) }}"
                        class="asset-input">
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="department_id" label="Department" :options="isset($departments) ? $departments->map(fn($d) => ['id' => $d->id, 'text' => $d->name])->toArray() : []" :selected="request('department_id')" placeholder="All Departments" :multiple="true" />
                </div>
            </x-assets.list-toolbar>
            <div class="lg:overflow-x-auto">
                <table class="asset-grid ui-table">
                    <thead>
                        <tr>
                            <th scope="col" class="lg:pl-4!">Asset / Movement</th>
                            <th scope="col">Recipient / Site</th>
                            <th scope="col">Out / Return</th>
                            <th scope="col">Status</th>
                            <th scope="col">Handled By</th>
                            <th scope="col">Documents</th>
                            <th scope="col">Notes</th>
                            <th scope="col" class="asset-controls lg:pr-4!">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            @php
                                $placement = $tx->placement;
                                $checkout = $tx->checkout;
                                $asset = $tx->asset && ! $tx->asset->trashed() ? $tx->asset : null;
                                $format = $placement ? 'd M Y' : 'd M Y H:i';
                            @endphp
                            <tr>
                                <td class="asset-identity pr-12 wrap-anywhere lg:min-w-40 lg:pr-2 lg:pl-4!">
                                    @if($asset)
                                        <a class="asset-link" href="{{ route('assets.show', $asset) }}">{{ $tx->tag }}</a>
                                    @else
                                        <span class="ui-meta">{{ $tx->tag }}</span>
                                    @endif
                                    <p class="text-theme-xs font-medium">{{ $tx->kind }}</p>
                                    <small>{{ $tx->model }}</small>
                                    <small class="font-mono">S/N {{ $tx->serial ?? '—' }}</small>
                                </td>
                                <td data-label="Recipient / Site" class="wrap-anywhere lg:min-w-36">
                                    <span class="font-medium">{{ $tx->recipient ?? '—' }}</span>
                                    @if($placement)
                                        @if($tx->location !== $tx->recipient)<small>{{ $tx->location }}</small>@endif
                                        <small>Requester · {{ $placement->handover_snapshot['internal_pic'] ?? '—' }}</small>
                                        @if($placement->previousPlacement)
                                            <small>Replaces <a class="asset-link" href="{{ route('placements.show', $placement->previousPlacement) }}">{{ $placement->previousPlacement->handover_snapshot['tag'] }}</a></small>
                                        @endif
                                        @if($placement->replacement)
                                            <small>Replaced by <a class="asset-link" href="{{ route('placements.show', $placement->replacement) }}">{{ $placement->replacement->handover_snapshot['tag'] }}</a></small>
                                        @endif
                                    @else
                                        <small>{{ $tx->department ?? '—' }}</small>
                                    @endif
                                </td>
                                <td data-label="Out / Return" class="text-theme-xs tabular-nums lg:whitespace-nowrap">
                                    <span>{{ $tx->out?->format($format) ?? '—' }}</span>
                                    @if($tx->in)
                                        <small>In · {{ $tx->in->format($format) }}</small>
                                    @elseif($tx->due)
                                        <div @class(['mt-1', 'font-medium text-error-700 dark:text-error-400' => $tx->overdueDays])>Due · {{ $tx->due->format('d M Y') }}</div>
                                    @elseif($placement)
                                        <small>Open-ended</small>
                                    @endif
                                </td>
                                <td data-label="Status">
                                    <x-ui.badge :color="$tx->in ? 'success' : ($tx->overdueDays ? 'danger' : 'info')" size="sm">
                                        {{ $tx->status() }}@if($tx->overdueDays) ({{ $tx->overdueDays }}d)@endif
                                    </x-ui.badge>
                                </td>
                                <td data-label="Handled By" class="text-theme-xs wrap-anywhere lg:min-w-28">
                                    <span>Out · {{ $tx->issuedBy ?? '—' }}</span>
                                    @if($tx->receivedBy)<small>In · {{ $tx->receivedBy }}</small>@endif
                                </td>
                                <td data-label="Documents" class="asset-wide">
                                    @include('pages.assets.partials.transaction-documents')
                                </td>
                                <td data-label="Notes" class="asset-wide text-theme-xs wrap-anywhere lg:min-w-28 lg:max-w-48">
                                    @if($tx->notes)<p>Out · {{ $tx->notes }}</p>@endif
                                    @if($tx->returnNotes)<p>In · {{ $tx->returnNotes }}</p>@endif
                                    @if(! $tx->notes && ! $tx->returnNotes)<span class="ui-meta">—</span>@endif
                                </td>
                                <td class="asset-controls asset-row-menu lg:pr-4!">
                                    @include('pages.assets.partials.transaction-actions')
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="8" variant="activity" title="No transactions yet"
                                description="Employee checkouts, customer placements and returns will appear here." />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$transactions" />
        </div>
    </div>
@endsection
