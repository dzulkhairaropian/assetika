@extends('layouts.app', ['title' => 'Transactions History'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="Transactions History"
            description="Track asset checkouts, due dates and returns. Open the related handover and loan documents."
            :items="[['label' => 'IT Assets', 'url' => route('assets.index')]]" :navigation="true" />

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null,       'label' => 'All Transactions',  'count' => $summary['total'] ?? 0,    'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'active',   'label' => 'Active Checkouts',  'count' => $summary['active'] ?? 0,   'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                    ['key' => 'overdue',  'label' => 'Overdue Loans',     'count' => $summary['overdue'] ?? 0,  'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
                    ['key' => 'returned', 'label' => 'Returned',          'count' => $summary['returned'] ?? 0, 'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                    ['key' => 'today',    'label' => 'Today',             'count' => $summary['today'] ?? 0,    'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                ];
            @endphp
            <x-assets.list-toolbar :tabs="$tabs" :current="request('tab')"
                placeholder="Search tag, serial, product..."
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
                        <option value="active" {{ request('type') == 'active' ? 'selected' : '' }}>Active Checkout</option>
                        <option value="returned" {{ request('type') == 'returned' ? 'selected' : '' }}>Returned</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="asset-field" for="filter-date_type">Date Filter Basis</label>
                    <select name="date_type" id="filter-date_type" class="asset-input">
                        <option value="both" {{ request('date_type', 'both') === 'both' ? 'selected' : '' }}>Both (Checked Out or Checked In Date)</option>
                        <option value="out_date" {{ request('date_type') === 'out_date' ? 'selected' : '' }}>Out Date Only (Checked Out)</option>
                        <option value="in_date" {{ request('date_type') === 'in_date' ? 'selected' : '' }}>In Date Only (Returned)</option>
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
                <table class="asset-grid">
                    <thead>
                        <tr>
                            <th scope="col">Checkout / Return</th>
                            <th scope="col">Asset</th>
                            <th scope="col">Status</th>
                            <th scope="col">Recipient</th>
                            <th scope="col">Handled By</th>
                            <th scope="col" class="text-center">Documents</th>
                            <th scope="col">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition-colors duration-150">
                                {{-- Date --}}
                                <td class="lg:whitespace-nowrap" data-label="Checkout / return">
                                    <div class="flex flex-col">
                                        <span class="text-xs font-mono font-medium text-gray-900 dark:text-white">
                                            Out: {{ $tx->checked_out_at?->format('d/m/Y H:i') ?? '-' }}
                                        </span>
                                        @if($tx->checked_in_at)
                                            <span class="text-[11px] text-gray-400 font-mono">In: {{ $tx->checked_in_at->format('d/m/Y H:i') }}</span>
                                        @elseif($tx->expected_return_date)
                                            <span class="text-[11px] font-mono {{ $tx->isOverdue() ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-blue-600 dark:text-blue-400' }}">
                                                Due: {{ $tx->expected_return_date->format('d/m/Y') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Asset Info --}}
                                <td class="asset-identity lg:whitespace-nowrap">
                                    <div class="flex flex-col">
                                        @if($tx->asset)
                                            <a href="{{ route('assets.show', $tx->asset->id) }}" class="font-bold font-mono text-brand-600 hover:text-brand-700 hover:underline dark:text-brand-400">
                                                {{ $tx->asset->asset_tag }}
                                            </a>
                                            <span class="text-[11px] font-medium text-gray-800 dark:text-gray-200">
                                                {{ optional($tx->asset->product)->name ?? $tx->asset->device_name }}
                                            </span>
                                            <span class="text-[11px] text-gray-400 font-mono">S/N: {{ $tx->asset->serial_number ?? '-' }}</span>
                                        @else
                                            <span class="text-gray-400 italic">Deleted Asset</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td class="lg:whitespace-nowrap" data-label="Status">
                                    @if($tx->checked_in_at)
                                        <x-ui.badge color="success" variant="light" size="sm">Returned</x-ui.badge>
                                    @elseif($tx->isOverdue())
                                        <x-ui.badge color="danger" variant="solid" size="sm">Overdue ({{ $tx->overdueDays() }}d)</x-ui.badge>
                                    @elseif($tx->expected_return_date)
                                        <x-ui.badge color="info" variant="light" size="sm">Active</x-ui.badge>
                                    @else
                                        <x-ui.badge color="brand" variant="light" size="sm">Active Checkout</x-ui.badge>
                                    @endif
                                </td>

                                {{-- Recipient --}}
                                <td class="lg:whitespace-nowrap" data-label="Recipient">
                                    <div class="flex flex-col">
                                        <span class="text-xs font-medium text-gray-900 dark:text-white">{{ $tx->checkedOutToUser->name ?? '-' }}</span>
                                        <span class="text-[11px] text-gray-400 uppercase tracking-wider">{{ $tx->department->name ?? $tx->checkedOutToUser?->department?->name ?? '-' }}</span>
                                    </div>
                                </td>

                                {{-- Handled By --}}
                                <td class="lg:whitespace-nowrap" data-label="Handled by">
                                    <div class="flex flex-col text-xs text-gray-700 dark:text-gray-300">
                                        <span>Out: {{ $tx->checkedOutByUser->name ?? '-' }}</span>
                                        @if($tx->checkedInByUser)
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">In: {{ $tx->checkedInByUser->name }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Handover document --}}
                                <td class="asset-wide lg:text-center" data-label="Documents">
                                    @if($tx->asset)
                                        <div class="flex flex-wrap items-center gap-1.5 lg:flex-nowrap lg:justify-center">
                                            <a href="{{ route('assets.bast', [$tx->asset->id, $tx->id, \App\Services\BastService::bastUrlSlug($tx->asset, $tx)]) }}" download="{{ \App\Services\BastService::bastUrlSlug($tx->asset, $tx) }}"
                                               class="asset-action px-2.5" title="Download Handover PDF">
                                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                                <span>Handover</span>
                                            </a>
                                            <a href="{{ route('assets.loan-form.checkout', [$tx->asset->id, $tx->id, \App\Services\BastService::loanFormUrlSlug($tx->asset, $tx)]) }}" download="{{ \App\Services\BastService::loanFormUrlSlug($tx->asset, $tx) }}"
                                               class="asset-action px-2.5" title="Download Equipment Loan Form PDF">
                                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                                <span>Loan</span>
                                            </a>
                                            <a href="{{ route('assets.bast.edit', [$tx->asset->id, $tx->id]) }}"
                                               class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-500 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400" title="Edit Handover Document" aria-label="Edit handover document for {{ $tx->asset->asset_tag }}">
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-gray-300 dark:text-gray-700">-</span>
                                    @endif
                                </td>

                                {{-- Notes --}}
                                <td class="asset-wide lg:max-w-xs" data-label="Notes" title="{{ $tx->checkout_notes ?? $tx->checkin_notes }}">
                                    @if($tx->checkout_notes)
                                        <span class="block text-xs text-gray-700 dark:text-gray-300">Out: {{ $tx->checkout_notes }}</span>
                                    @endif
                                    @if($tx->checkin_notes)
                                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">In: {{ $tx->checkin_notes }}</span>
                                    @endif
                                    @if(!$tx->checkout_notes && !$tx->checkin_notes)
                                        <span class="text-gray-400 italic text-[11px]">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" variant="activity" title="No transactions yet"
                                description="Checkouts and returns will appear here." />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$transactions" />
        </div>
    </div>
@endsection
