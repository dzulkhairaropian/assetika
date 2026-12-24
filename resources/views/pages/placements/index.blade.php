@extends('layouts.app', ['title' => 'Customer Placements'])

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="Customer Placements" :items="[['label' => 'IT Assets', 'url' => route('assets.index')]]" />
    <p class="-mt-3 text-xs text-gray-600 dark:text-gray-400">Track equipment at customer sites, signed handovers and upcoming returns.</p>
    @include('pages.assets.partials.section-nav')
    @include('pages.placements.feedback')
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="space-y-3 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav aria-label="Placement status" class="flex max-w-full gap-1 overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
                    @foreach($tabs as $key => $label)
                        <a href="{{ route('placements.index', ['tab' => $key] + request()->except(['tab','page'])) }}"
                            @if($tab === $key) aria-current="page" @endif
                            class="flex shrink-0 items-center gap-2 rounded-md px-2.5 py-1.5 text-xs font-semibold {{ $tab === $key ? 'bg-white text-gray-900 shadow-xs dark:bg-gray-800 dark:text-white' : 'text-gray-600 hover:text-brand-600 dark:text-gray-400' }}">
                            {{ $label }}
                            <x-ui.badge size="sm" :color="match ($key) { 'active' => 'success', 'overdue' => 'error', 'due' => 'warning', default => 'secondary' }">{{ number_format($counts[$key]) }}</x-ui.badge>
                        </a>
                    @endforeach
                </nav>
                <div class="flex flex-wrap gap-2">
                    <a class="placement-action" href="{{ route('customers.index') }}"><i data-lucide="building-2" class="size-4"></i>Customers &amp; Sites</a>
                    <a class="placement-primary" href="{{ route('placements.create') }}"><i data-lucide="plus" class="size-4"></i>New Placement</a>
                </div>
            </div>
            <form class="flex flex-wrap items-center gap-2" method="GET" role="search">
                @foreach(request()->only(['tab', 'per_page', 'asset_id', 'site_id']) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <label class="relative min-w-0 grow basis-full sm:basis-64 sm:max-w-sm">
                    <span class="sr-only">Search placements</span>
                    <i data-lucide="search" class="pointer-events-none absolute top-3 left-3 size-4 text-gray-400"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Asset, customer, site, PIC or document" class="placement-input pl-9">
                </label>
                <select name="purpose" aria-label="Purpose" class="placement-input w-auto max-w-full">
                    <option value="">All purposes</option>
                    @foreach(App\Models\AssetPlacement::PURPOSES as $key => $purpose)
                        <option value="{{ $key }}" @selected(request('purpose') === $key)>{{ $purpose }}</option>
                    @endforeach
                </select>
                <label class="flex min-h-10 cursor-pointer items-center gap-2 px-1 text-xs font-medium text-gray-700 dark:text-gray-300">
                    <input name="unsigned" type="checkbox" value="1" @checked(request()->boolean('unsigned')) class="size-4 rounded border-gray-300 accent-brand-600">Awaiting signature
                </label>
                <button class="placement-action">Search</button>
                @if(request()->anyFilled(['search','site_id','asset_id','purpose','unsigned']))
                    <a class="placement-link px-1" href="{{ route('placements.index') }}">Clear filters</a>
                @endif
                @if($tab === 'due')
                    <span class="text-xs text-gray-500 sm:ml-auto dark:text-gray-400">Due in the next {{ App\Models\AssetPlacement::DUE_DAYS }} days</span>
                @endif
            </form>
        </div>
        <table class="ui-table block w-full text-left text-xs text-gray-700 lg:table dark:text-gray-300">
            <thead class="hidden border-y border-gray-200 bg-gray-50 lg:table-header-group dark:border-gray-800 dark:bg-gray-950">
                <tr>
                    @foreach(['Asset / Purpose', 'Customer / Site', 'Contacts', 'Placement period', 'Status', 'Handover', 'Action'] as $heading)
                        <th scope="col" class="px-4 py-3 font-semibold {{ $loop->last ? 'text-right' : '' }}">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="block divide-y divide-gray-100 border-t border-gray-100 lg:table-row-group lg:border-0 dark:divide-gray-800 dark:border-gray-800">
                @forelse($placements as $p)
                    <tr class="grid grid-cols-2 items-start gap-3 p-4 wrap-anywhere lg:table-row lg:align-middle">
                        <td class="lg:px-4 lg:py-3">
                            <a class="placement-link" href="{{ route('placements.show', $p) }}">{{ $p->handover_snapshot['tag'] }}</a>
                            <div class="mt-1 text-gray-500 dark:text-gray-400">{{ App\Models\AssetPlacement::PURPOSES[$p->purpose] }}</div>
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            <a class="font-semibold hover:underline" href="{{ route('placements.index', ['site_id' => $p->customer_site_id]) }}">{{ $p->site->customer->name }}</a>
                            <div class="mt-1 text-gray-500 dark:text-gray-400">{{ $p->site->name }}</div>
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            <span class="font-medium">{{ $p->customer_pic ?? $p->contact ?? '—' }}</span>
                            @unless($p->handovers->contains('kind', 'requester'))
                                <div class="mt-1 text-gray-500 dark:text-gray-400">Internal &middot; {{ $p->handover_snapshot['internal_pic'] }}</div>
                            @endunless
                            @foreach($p->handovers as $doc)
                                <div class="mt-1 text-gray-500 dark:text-gray-400">{{ ucfirst($doc->kind) }} &middot; {{ $doc->contactName() }}</div>
                            @endforeach
                        </td>
                        <td class="tabular-nums lg:px-4 lg:py-3">
                            {{ $p->placed_at->format('d M Y') }}
                            <div class="mt-1 text-gray-500 dark:text-gray-400">
                                @if($p->returned_at)
                                    Back {{ $p->returned_at->format('d M Y') }}
                                @elseif($p->expected_return_date)
                                    Due {{ $p->expected_return_date->format('d M Y') }}
                                @else
                                    Open-ended
                                @endif
                            </div>
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            <x-ui.badge size="sm" :color="match($p->state) { 'Overdue' => 'error', 'Due Soon' => 'warning', 'Active' => 'success', default => 'secondary' }">{{ $p->state }}</x-ui.badge>
                            @if($p->active && $p->expected_return_date)
                                @php
                                    $days = (int) today()->diffInDays($p->expected_return_date);
                                @endphp
                                <p class="mt-1 text-[11px] {{ $days < 0 ? 'text-error-700 dark:text-error-400' : 'text-gray-500 dark:text-gray-400' }}">
                                    {{ $days === 0 ? 'Due today' : abs($days).' '.Str::plural('day', abs($days)).($days < 0 ? ' late' : ' left') }}
                                </p>
                            @endif
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            @forelse($p->handovers as $doc)
                                <a class="placement-link flex min-h-7 items-center gap-1" href="{{ route('placements.document', [$p, $doc->kind]) }}" title="{{ $doc->number }}">
                                    <i data-lucide="download" class="size-3.5 shrink-0"></i>{{ ucfirst($doc->kind) }} PDF
                                </a>
                            @empty
                                <a class="placement-link" href="{{ route('placements.document', [$p, 'handover']) }}">{{ $p->handover_number }}</a>
                            @endforelse
                            <a class="block text-gray-600 hover:underline dark:text-gray-400" href="{{ route('placements.show', $p) }}#documents">
                                @if($p->handovers->isNotEmpty())
                                    {{ $p->handover_number }} &middot; {{ $p->handovers->whereNotNull('signed_path')->count() }}/{{ $p->handovers->count() }} signed
                                @else
                                    {{ $p->signed_path ? 'Signed copy' : 'Upload signed copy' }}
                                @endif
                            </a>
                        </td>
                        <td class="col-span-2 text-right lg:px-4 lg:py-3">
                            <x-assets.row-actions :tag="$p->handover_snapshot['tag']">
                                @php
                                    $details = route('placements.show', $p);
                                    $actions = array_filter([
                                        'View Details' => ['eye', $details],
                                        'Edit Placement' => $p->active ? ['pencil', route('placements.edit', $p)] : null,
                                        'Handover Documents' => ['files', $details.'#documents'],
                                        'Return or Replace' => $p->active ? ['arrow-left-right', $details.'#placement-return'] : null,
                                    ]);
                                @endphp
                                @foreach($actions as $label => [$icon, $url])
                                    <a href="{{ $url }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5">
                                        <i data-lucide="{{ $icon }}" class="size-4 text-gray-400" aria-hidden="true"></i>{{ $label }}
                                    </a>
                                @endforeach
                            </x-assets.row-actions>
                        </td>
                    </tr>
                @empty
                    <x-empty-state columns="7" variant="activity" title="No customer placements yet" description="Choose a ready asset and enter the customer site to create your first handover." actionLabel="New Placement" :actionHref="route('placements.create')" />
                @endforelse
            </tbody>
        </table>
        @if($placements->total())<x-common.table-pagination :paginator="$placements" :sizes="[10,25,50,100]" />@endif
    </section>
</div>
@endsection
