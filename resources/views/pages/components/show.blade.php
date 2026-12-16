@extends('layouts.app')

@section('content')
    @php
        $host = $component->assignedAsset;
        $canInstall = $component->canInstall();
        $identity = $component->component_tag ?: $component->name;
        $specs = [
            'Category' => $component->category?->name,
            'Manufacturer' => $component->manufacturer ?: $component->product?->brand?->name,
            'Model / Specification' => $component->model_number,
            'Serial Number' => $component->serial,
            'Storage Location' => $component->location?->name,
            'Quantity' => $component->qty,
            'Minimum Stock' => $component->min_qty,
            'Vendor' => $component->vendor?->name,
            'Purchase Date' => $component->purchase_date?->format('d M Y'),
            'Unit Cost' => $component->purchase_cost !== null ? 'Rp '.number_format($component->purchase_cost, 0, ',', '.') : null,
            'Warranty' => $component->warranty_months ? $component->warranty_months.' months' : null,
            'Release Date' => $component->release_date?->format('d M Y'),
        ];
        $tabs = [
            'details' => ['Specifications', 'list'],
            'custody' => ['Custody History', 'history'],
            'tickets' => ['Maintenance Log', 'wrench'],
        ];
    @endphp
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Component Details" :items="[['label' => 'Components', 'url' => route('components.index')]]" />
        @include('pages.components._feedback')
        <header class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 flex flex-wrap items-center justify-between gap-3 p-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                    <i data-lucide="cpu" class="size-5"></i>
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="break-all font-mono text-lg font-semibold text-gray-900 dark:text-white">{{ $identity }}</h2>
                        @include('pages.components._badge')
                    </div>
                    <p class="break-words text-xs text-gray-600 dark:text-gray-300">{{ $component->name }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('components.index') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="arrow-left" class="size-3.5"></i>Back to Components</a>
                <a href="{{ route('components.edit', $component) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="edit-3" class="size-3.5"></i>Edit</a>
            </div>
        </header>

        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
            <section id="assignment" class="scroll-mt-24 rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3 p-4 text-xs text-gray-700 xl:col-start-2 xl:row-start-1 dark:text-gray-300">
                <h3 class="flex items-center gap-2 border-b border-gray-100 pb-3 text-sm font-semibold text-gray-900 dark:border-gray-800 dark:text-white">
                    <i data-lucide="monitor" class="size-4 text-brand-500"></i>{{ $host ? 'Installed On' : 'Host Asset' }}
                </h3>
                @if($host)
                    <div>
                        <a href="{{ route('assets.show', $host) }}" class="font-mono text-sm font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $host->asset_tag }}</a>
                        <p class="mt-1">{{ $host->device_name ?: $host->product?->name }}</p>
                    </div>
                    <dl class="space-y-2">
                        @foreach(['Holder' => $host->assignedToUser?->name, 'Department' => $host->department?->name, 'Installed' => $component->release_date?->format('d M Y')] as $key => $value)
                            <div class="flex justify-between gap-3">
                                <dt class="text-gray-500 dark:text-gray-400">{{ $key }}</dt>
                                <dd class="text-right font-medium">{{ $value ?? '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if($host || $canInstall)
                    <form action="{{ route($host ? 'components.checkin' : 'components.checkout', $component) }}" method="POST"
                          @if($host) onsubmit="return confirm('Detach this component and return it to stock?')" @endif class="space-y-3">
                        @csrf
                        @if($host)
                            <input type="hidden" name="host_id" value="{{ $host->id }}">
                        @else
                            <x-form.searchable-select name="asset_id" label="Target IT Asset" :options="$assetOpts" :selected="old('asset_id')" placeholder="Search asset tag, device or user" :required="true" />
                            <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Installation Date *
                                <input type="date" name="release_date" value="{{ old('release_date', today()->toDateString()) }}" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                            </label>
                        @endif
                        <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ $host ? 'Removal Notes' : 'Installation Notes' }}
                            <textarea name="notes" rows="2" class="py-2 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">{{ old('notes') }}</textarea>
                        </label>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Confirmation records a custody event and a maintenance ticket.</p>
                        <button type="submit" class="w-full inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <i data-lucide="{{ $host ? 'unplug' : 'plug' }}" class="size-4"></i>
                            {{ $host ? 'Detach from Asset' : 'Install on Asset' }}
                        </button>
                    </form>
                @elseif($component->assigned_asset_id)
                    <p>The assigned host is unavailable.</p>
                @else
                    <p>Only components in stock with a ready status can be installed.</p>
                @endif
            </section>

            <div class="min-w-0 space-y-3 xl:col-start-1 xl:row-start-1" x-data="{
                tab: 'details',
                readTab() {
                    const hash = window.location.hash.slice(1);
                    this.tab = ['custody', 'tickets'].includes(hash) ? hash : 'details';
                }
            }" x-init="readTab()" @hashchange.window="readTab()">
                <nav aria-label="Component sections" class="flex max-w-full overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
                    @foreach($tabs as $key => [$caption, $icon])
                        <a href="#{{ $key }}" :aria-current="tab === '{{ $key }}' ? 'page' : null"
                           :class="tab === '{{ $key }}' ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
                           class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold">
                            <i data-lucide="{{ $icon }}" class="size-3.5"></i>{{ $caption }}
                        </a>
                    @endforeach
                </nav>
                <section x-show="tab === 'details'" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 p-4">
                    <dl class="grid gap-x-6 gap-y-4 text-xs sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($specs as $key => $value)
                            <div class="min-w-0">
                                <dt class="text-gray-500 dark:text-gray-400">{{ $key }}</dt>
                                <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white {{ $key === 'Serial Number' ? 'font-mono' : '' }}">{{ $value ?? '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if($component->notes)
                        <div class="mt-4 border-t border-gray-100 pt-3 text-xs dark:border-gray-800">
                            <h3 class="font-semibold text-gray-900 dark:text-white">Notes</h3>
                            <p class="mt-1 whitespace-pre-line break-words text-gray-600 dark:text-gray-300">{{ $component->notes }}</p>
                        </div>
                    @endif
                </section>
                <div x-show="tab === 'custody'" x-cloak>
                    @include('pages.assets.partials.custody-events', ['events' => $component->custodyEvents, 'showAsset' => true])
                </div>
                <section x-show="tab === 'tickets'" x-cloak class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 overflow-x-auto">
                    <h3 class="px-4 py-3 text-xs font-semibold text-gray-700 dark:text-gray-300">Recent tickets for this component or its current host</h3>
                    <table class="w-full text-left text-xs text-gray-800 dark:text-gray-200">
                        <thead class="border-y border-gray-100 bg-gray-50 text-left text-xs font-medium text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
                            <tr class="[&>th]:px-4 [&>th]:py-2.5 [&>th]:font-medium"><th>Ticket</th><th>Subject</th><th>Status</th><th>Created</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($tickets as $ticket)
                                <tr class="[&>td]:px-4 [&>td]:py-2.5">
                                    <td><a href="{{ route('tickets.show', $ticket) }}" class="whitespace-nowrap font-mono font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $ticket->request_id ?: '#'.$ticket->id }}</a></td>
                                    <td class="min-w-44">{{ $ticket->display_subject }}</td>
                                    <td><x-ui.badge size="sm" :color="$ticket->status?->color ?? 'secondary'">{{ $ticket->status?->name ?? 'Open' }}</x-ui.badge></td>
                                    <td class="whitespace-nowrap">{{ $ticket->created_at?->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-8 text-center text-gray-500 dark:text-gray-400">No related tickets found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>
            </div>
        </div>
    </div>
@endsection
