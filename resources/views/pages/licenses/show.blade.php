@extends('layouts.app')

@section('content')
    @php
        $breadcrumbLabel = $license->license_tag;
        $breadcrumbItems = [
            ['label' => 'Licenses', 'url' => route('licenses.index')],
            ['label' => $breadcrumbLabel],
        ];
        $isExpired = $license->expiration_date && $license->expiration_date->lt(today());

        $activeSeatAssignments = $license->getRelation('seats')->whereNull('checked_in_at');
        $availableSeats = max(0, $license->seats - $activeSeatAssignments->count());
        $seatHistory = $license->getRelation('seats')->whereNotNull('checked_in_at')->sortByDesc('checked_in_at');
    @endphp

    <div class="space-y-4" x-data="{ historyOpen: location.hash === '#history' }"
        @hashchange.window="historyOpen = location.hash === '#history'">
        <x-common.page-breadcrumb pageTitle="License Details" :items="$breadcrumbItems" />

        <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">
            Software seat allocations, license activation keys, and assigned employees/hardware.
        </p>

        @if(session('success')) <x-ui.alert variant="success" message="{{ session('success') }}" /> @endif
        @if(session('error')) <x-ui.alert variant="error" message="{{ session('error') }}" /> @endif

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="break-all font-mono text-xl font-semibold tracking-tight text-gray-900 dark:text-white">
                                {{ $license->license_tag }}
                            </h2>
                            @if($isExpired)
                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700 dark:bg-rose-500/10 dark:text-rose-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    Expired ({{ $license->expiration_date->format('d M Y') }})
                                </span>
                            @elseif($availableSeats <= 0)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                                    All {{ $license->seats }} Seats Allocated
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    {{ $availableSeats }} of {{ $license->seats }} Seats Available
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $license->name }}</span>
                            <span class="mx-1">·</span> {{ $license->company?->name ?? 'Company not set' }}
                            <span class="mx-1">·</span> {{ $license->manufacturer ?? 'Unspecified manufacturer' }}
                            <span class="mx-1">·</span> {{ $license->license_email ?: 'No license account' }}
                        </p>
                    </div>
                </div>

                {{-- Action Toolbar --}}
                <div class="flex flex-wrap items-center gap-2">
                    @if($availableSeats > 0 && ! $isExpired)
                        <a href="#assign-seat" @click="historyOpen = false" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
                            <i data-lucide="user-plus" class="h-3.5 w-3.5"></i>
                            Check Out Seat
                        </a>
                    @endif
                    @if($activeSeatAssignments->isNotEmpty())
                        <a href="#active-seats" @click="historyOpen = false" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                            <i data-lucide="log-in" class="h-3.5 w-3.5"></i> Check In
                        </a>
                    @endif
                    <a href="{{ route('licenses.edit', $license) }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-xs hover:bg-gray-50 active:scale-[0.98] dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                        <i data-lucide="edit-3" class="h-3.5 w-3.5"></i>
                        Edit
                    </a>
                    <a href="{{ route('licenses.index') }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 shadow-xs hover:bg-gray-50 active:scale-[0.98] dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                        Back to List
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            {{-- Left Column: License Overview & Terms --}}
            <div class="space-y-4 lg:col-span-1">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Subscription & Seats</h3>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-500">Assigned Seats</dt>
                            <dd class="font-semibold text-gray-900 dark:text-white">{{ number_format($activeSeatAssignments->count()) }} / {{ number_format($license->seats) }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Available Seats</dt>
                            <dd class="font-bold {{ $availableSeats > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ number_format($availableSeats) }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Purchase Date:</dt>
                            <dd class="font-mono text-gray-800 dark:text-gray-200">{{ $license->purchase_date?->format('d M Y') ?? '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Expiration Date:</dt>
                            <dd class="font-mono {{ $isExpired ? 'text-rose-600 font-bold' : 'text-gray-800 dark:text-gray-200' }}">
                                {{ $license->expiration_date?->format('d M Y') ?? 'Never (Perpetual)' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-gray-100 pt-2.5 dark:border-gray-800">
                            <dt class="text-gray-500 dark:text-gray-400">Procurement Cost:</dt>
                            <dd class="font-mono font-semibold text-gray-900 dark:text-white">
                                Rp {{ number_format($license->purchase_cost ?? 0, 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="border-t border-gray-100 pt-2.5 dark:border-gray-800">
                            <dt class="text-gray-500">Product Key / Serial</dt>
                            <dd class="mt-1">
                                @if(filled($license->product_key))
                                    <x-product-key :source="route('licenses.product-key', $license)" />
                                @else
                                    &mdash;
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                @if($license->notes)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-gray-900">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Remarks</h4>
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">{{ $license->notes }}</p>
                    </div>
                @endif
            </div>

            {{-- Right Column: Seat Assignment Manager --}}
            <div class="min-w-0 lg:col-span-2 space-y-4">
                <nav aria-label="Seat activity" class="inline-flex rounded-lg bg-gray-100 p-1 text-xs font-medium text-gray-600 dark:bg-gray-950 dark:text-gray-300">
                    <a href="#active-seats" @click="historyOpen = false" :class="!historyOpen && 'bg-white shadow-xs dark:bg-gray-800 dark:text-white'" class="rounded-md px-3 py-1.5">Seats ({{ $activeSeatAssignments->count() }}/{{ $license->seats }})</a>
                    <a href="#history" @click="historyOpen = true" :class="historyOpen && 'bg-white shadow-xs dark:bg-gray-800 dark:text-white'" class="rounded-md px-3 py-1.5">History ({{ $seatHistory->count() }})</a>
                </nav>
                @if($availableSeats > 0 && ! $isExpired)
                    <div x-show="!historyOpen" id="assign-seat" class="scroll-mt-24 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 shadow-sm">
                        <div class="border-b border-gray-100 pb-3 dark:border-gray-800 mb-4 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Check Out Seat</h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">Assign one seat to a user or an asset.</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                                {{ $availableSeats }} Seats Remaining
                            </span>
                        </div>

                        <form action="{{ route('licenses.checkout', $license) }}" method="POST" class="space-y-4"
                            x-data="{ targetType: @js(old('assigned_to_type', 'user')), userOptions: @js($userOpts), assetOptions: @js($assetOpts) }">
                            @csrf
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="assigned_to_type" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Assign To</label>
                                    <select id="assigned_to_type" name="assigned_to_type" x-model="targetType" @change="$dispatch('set-select-options', { name: 'assigned_to_id', options: $event.target.value === 'asset' ? assetOptions : userOptions, selectedId: '' })" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition">
                                        <option value="user">User</option>
                                        <option value="asset">Asset</option>
                                    </select>
                                </div>
                                <div>
                                    <x-form.searchable-select name="assigned_to_id" label="Recipient" :options="old('assigned_to_type') === 'asset' ? $assetOpts : $userOpts" :selected="old('assigned_to_id')" placeholder="Select recipient" required="true" />
                                    @error('assigned_to_id') <p class="mt-1 text-xs text-error-500">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="seat_notes" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-400">Seat Notes (Optional)</label>
                                    <input id="seat_notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Primary development machine / Office workstation"
                                        class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 transition" />
                                </div>
                            </div>
                            <div class="flex justify-end pt-1">
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-brand-600 active:scale-[0.98] transition">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    Check Out Seat
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                {{-- Seat Assignments Table Card --}}
                <div id="active-seats" x-show="!historyOpen" class="scroll-mt-24 rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
                    <div class="flex items-center justify-between border-b border-gray-100 p-4 dark:border-gray-800">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white">Active Checkouts ({{ $activeSeatAssignments->count() }})</h3>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">Current seat holders and checkout dates</p>
                        </div>
                    </div>

                    <div class="max-w-full overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/70 dark:border-gray-800 dark:bg-gray-950 text-[11px] text-gray-400 font-semibold uppercase">
                                    <th class="px-4 py-2.5 text-start">Assigned To</th>
                                    <th class="px-4 py-2.5 text-start">Type</th>
                                    <th class="px-4 py-2.5 text-start">Checked Out</th>
                                    <th class="px-4 py-2.5 text-start">Notes</th>
                                    <th class="px-4 py-2.5 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($activeSeatAssignments as $seat)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                                        <td class="px-4 py-2.5 whitespace-nowrap font-medium text-gray-900 dark:text-white">
                                            {{ $seat->assignedTo?->asset_tag ?? $seat->assignedTo?->name ?? 'N/A' }}
                                        </td>
                                        <td class="px-4 py-2.5 whitespace-nowrap text-gray-500 text-[11px]">
                                            {{ class_basename($seat->assigned_to_type) }}
                                        </td>
                                        <td class="px-4 py-2.5 whitespace-nowrap font-mono text-gray-600 dark:text-gray-400">
                                            {{ $seat->checked_out_at?->format('d M Y, H:i') ?? '—' }}
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400">{{ $seat->notes ?: '—' }}</td>
                                        <td class="px-4 py-2.5 text-end whitespace-nowrap">
                                            <form action="{{ route('licenses.checkin', ['license' => $license, 'seat' => $seat]) }}" method="POST" class="inline-flex">
                                                @csrf
                                                <button type="submit" onclick="return confirm('Check in this license seat?')" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-100 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-400 transition">
                                                    Check In
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                            @if($isExpired)
                                                No active checkouts. This license has expired.
                                            @else
                                                No active checkouts. Use Check Out Seat above to assign one.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="history" x-show="historyOpen" x-cloak class="scroll-mt-24 overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                    <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-800">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white">Check-in History ({{ $seatHistory->count() }})</h3>
                    </div>
                    <div class="max-w-full overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-gray-50/70 text-[11px] text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                                <tr>
                                    <th class="px-4 py-2.5 text-start">Assigned To</th>
                                    <th class="px-4 py-2.5 text-start">Type</th>
                                    <th class="px-4 py-2.5 text-start">Checked Out</th>
                                    <th class="px-4 py-2.5 text-start">Checked In</th>
                                    <th class="px-4 py-2.5 text-start">Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($seatHistory as $seat)
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $seat->assignedTo?->asset_tag ?? $seat->assignedTo?->name ?? 'Removed recipient' }}</td>
                                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400">{{ class_basename($seat->assigned_to_type) }}</td>
                                        <td class="px-4 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-400">{{ $seat->checked_out_at?->format('d M Y, H:i') ?? '—' }}</td>
                                        <td class="px-4 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-400">{{ $seat->checked_in_at->format('d M Y, H:i') }}</td>
                                        <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400">{{ $seat->notes ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">No check-in history yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
