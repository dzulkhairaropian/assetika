@extends('layouts.app', ['title' => 'Software Licenses'])

@section('content')
    @php
        $tabs = [
            ['key' => null, 'label' => 'All Licenses', 'count' => $summary['total'], 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
            ['key' => 'today', 'label' => 'Added Today', 'count' => $summary['today'], 'badge' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300'],
            ['key' => 'expiring', 'label' => 'Expiring Soon', 'count' => $summary['expiring'], 'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300'],
            ['key' => 'expired', 'label' => 'Expired', 'count' => $summary['expired'], 'badge' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300'],
        ];
        $sorts = ['license_tag' => 'License Tag', 'name' => 'Software', 'seats' => 'Seats', 'manufacturer' => 'Manufacturer', 'expiration_date' => 'Expiration'];
    @endphp

    <div class="space-y-4" x-data="{
        ids: @js($licenses->getCollection()->modelKeys()),
        selected: [],
        get selectAll() { return this.ids.length > 0 && this.selected.length === this.ids.length },
        toggleAll() { this.selected = this.selectAll ? [] : [...this.ids] }
    }">
        <x-assets.page-header heading="Software Licenses"
            description="Track software licenses, seat assignments and renewals due in the next 30 days." />

        <div class="asset-surface">
            <x-assets.list-toolbar :tabs="$tabs" :current="request('tab')" :mobile-grid="true"
                placeholder="Search licenses..." :filter-keys="['company_id', 'manufacturer', 'created_from', 'created_to']"
                :sorts="$licenses->isNotEmpty() ? $sorts : []" :selectable="$licenses->isNotEmpty()">
                <x-slot:actions>
                    <a href="{{ route('licenses.create') }}" class="asset-primary">
                        <i data-lucide="plus" class="size-4" aria-hidden="true"></i> Add License
                    </a>
                </x-slot:actions>
                <x-form.searchable-select name="company_id" label="Company" placeholder="All companies"
                    :options="$companies->map(fn ($company) => ['id' => $company->id, 'text' => $company->name])->all()"
                    :selected="request('company_id')" :multiple="true" class="min-w-0" input-class="asset-input" />
                <x-form.searchable-select name="manufacturer" label="Manufacturer" placeholder="All manufacturers"
                    :options="$manufacturers->map(fn ($brand) => ['id' => $brand, 'text' => $brand])->all()"
                    :selected="request('manufacturer')" :multiple="true" class="min-w-0" input-class="asset-input" />
                <label class="asset-field">
                    Added from
                    <input type="date" name="created_from" class="asset-input min-w-0" value="{{ request('created_from') }}">
                </label>
                <label class="asset-field">
                    Added to
                    <input type="date" name="created_to" class="asset-input min-w-0" value="{{ request('created_to') }}">
                </label>
            </x-assets.list-toolbar>

            <form action="{{ route('licenses.bulk-delete') }}" method="POST" x-show="selected.length" x-cloak
                  @submit="if (!confirm('Delete ' + selected.length + ' selected licenses?')) $event.preventDefault()"
                  class="flex flex-wrap items-center gap-3 border-t border-brand-100 bg-brand-50 px-4 py-2 dark:border-gray-800 dark:bg-brand-500/10">
                @csrf
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <span class="text-theme-sm font-medium" aria-live="polite"><span x-text="selected.length"></span> selected</span>
                <button type="button" class="asset-link" @click="selected = []">Clear selection</button>
                <x-ui.button type="submit" size="sm" variant="danger" class="ml-auto">
                    <i data-lucide="trash-2" class="size-4" aria-hidden="true"></i> Delete Selected
                </x-ui.button>
            </form>

            <div class="lg:overflow-x-auto">
                <table class="asset-grid ui-table">
                    <caption class="sr-only">Software licenses and seat assignments</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="w-10 text-center">
                                <input type="checkbox" class="asset-select" aria-label="Select all licenses on this page"
                                       :checked="selectAll" @change="toggleAll()" x-effect="$el.indeterminate = selected.length > 0 && !selectAll">
                            </th>
                            @foreach($sorts as $column => $label)
                                <th scope="col"><x-common.sortable-header :column="$column" :label="$label" /></th>
                            @endforeach
                            <th scope="col" class="asset-controls lg:pr-4!">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($licenses as $license)
                            @php
                                $detail = route('licenses.show', $license);
                                $used = $license->active_seats_count;
                                $available = max(0, $license->seats - $used);
                                $expires = $license->expiration_date;
                                $expired = $expires && $expires->lt($today);
                                $canAssign = !$expired && $available > 0;
                            @endphp
                            <tr :aria-selected="selected.includes({{ $license->id }})">
                                <td class="asset-pick">
                                    <label class="flex size-10 cursor-pointer items-center justify-center">
                                        <input type="checkbox" value="{{ $license->id }}" x-model.number="selected"
                                               class="asset-select" aria-label="Select {{ $license->license_tag }}">
                                    </label>
                                </td>
                                <td class="asset-identity wrap-anywhere max-lg:pr-0! lg:w-1/5">
                                    <a href="{{ $detail }}" class="text-brand-600 hover:underline dark:text-brand-400">{{ $license->license_tag }}</a>
                                    @if($license->company)
                                        <p class="ui-meta">{{ $license->company->name }}</p>
                                    @else
                                        <a href="{{ route('licenses.edit', $license) }}" class="asset-link block">Set company</a>
                                    @endif
                                </td>
                                <td data-label="Software / Account" class="asset-wide wrap-anywhere lg:w-1/4">
                                    <a href="{{ $detail }}" class="font-medium text-gray-900 hover:text-brand-600 hover:underline dark:text-white dark:hover:text-brand-400">
                                        {{ $license->name }}
                                    </a>
                                    @if($license->license_email)
                                        <p class="ui-meta">{{ $license->license_email }}</p>
                                    @endif
                                    @if($license->has_product_key)
                                        <x-product-key :source="route('licenses.product-key', $license)" :label="'product key for '.$license->license_tag" />
                                    @endif
                                </td>
                                <td data-label="Seats" class="tabular-nums lg:whitespace-nowrap">
                                    <span class="font-medium">{{ number_format($used) }} / {{ number_format($license->seats) }} used</span>
                                    @if(!$available)
                                        <p class="text-theme-xs font-medium text-warning-700 dark:text-warning-300">Full</p>
                                    @else
                                        <p class="ui-meta">{{ number_format($available) }} {{ $expired ? 'unused' : 'available' }}</p>
                                    @endif
                                </td>
                                <td data-label="Manufacturer" class="wrap-anywhere lg:max-w-40">{{ $license->manufacturer ?: '—' }}</td>
                                <td data-label="Expiration" class="asset-wide lg:whitespace-nowrap">
                                    <div class="flex flex-wrap items-center gap-2 lg:flex-col lg:items-start lg:gap-1">
                                        @if($expires)
                                            <time datetime="{{ $expires->toDateString() }}" class="tabular-nums">{{ $expires->format('d M Y') }}</time>
                                            @if($expired)
                                                <x-ui.badge size="sm" color="error" lucideIcon="circle-alert">Expired</x-ui.badge>
                                            @elseif($expires->lte($renewalDeadline))
                                                @php $days = (int) $today->diffInDays($expires); @endphp
                                                <x-ui.badge size="sm" color="warning" lucideIcon="clock" class="normal-case!">
                                                    {{ $days === 0 ? 'Due today' : $days.' '.Str::plural('day', $days).' left' }}
                                                </x-ui.badge>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center gap-1.5 text-theme-sm text-gray-600 dark:text-gray-400">
                                                <i data-lucide="infinity" class="size-4" aria-hidden="true"></i> Perpetual
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="asset-controls lg:pr-4!">
                                    @include('pages.licenses._actions')
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" title="No licenses yet"
                                description="Add a software license to track seats, renewals and assignments."
                                action-label="Add License" :action-href="route('licenses.create')"
                                secondary-label="Import CSV" :secondary-href="route('import.index')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$licenses" />
        </div>
    </div>
@endsection
