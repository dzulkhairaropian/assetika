@php
    $hasSites = $customers->contains(fn ($customer) => $customer->sites->isNotEmpty());
    $modes = array_filter([
        'existing' => $hasSites ? 'Saved site' : null,
        'site' => $customers->isNotEmpty() ? 'New site' : null,
        'customer' => 'New customer',
    ]);
    $mode = in_array(old('destination'), array_keys($modes), true) ? old('destination') : array_key_first($modes);
    $purpose = old('purpose', $placement?->purpose ?? 'instrument');
    $placed = old('placed_at', $placement?->placed_at?->toDateString() ?? today()->toDateString());
@endphp
<form method="POST" action="{{ $placement ? route('placements.update', $placement) : route('placements.store') }}"
      class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_310px] lg:grid-rows-[auto_1fr] xl:grid-cols-[minmax(0,1fr)_340px]"
      x-data="{ mode: @js($mode), purpose: @js($purpose), placed: @js($placed) }">
    @csrf
    @if($placement)
        @method('PUT')
    @else
        <input type="hidden" name="asset_id" value="{{ $asset->id }}">
    @endif
    <section class="placement-panel min-w-0 lg:col-start-2 lg:row-start-1">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold">Selected asset</h2>
            @unless($placement)
                <a href="{{ $picker }}" class="placement-link">Change asset</a>
            @endunless
        </div>
        <div class="flex items-start gap-3 wrap-anywhere">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                <i data-lucide="monitor" class="size-5"></i>
            </div>
            <div>
                <a href="{{ route('assets.show', $asset) }}" target="_blank" rel="noopener" class="placement-link">{{ $asset->asset_tag }} <i data-lucide="arrow-up-right" class="inline size-3.5"></i></a>
                <p class="mt-0.5 text-xs">{{ $asset->device_name }} &middot; {{ $asset->product?->brand?->name }} {{ $asset->product?->model ?: $asset->product?->name }}</p>
            </div>
        </div>
        <dl class="placement-facts">
            <dt>Serial number</dt><dd>{{ $asset->serial_number ?: 'Not recorded' }}</dd>
            <dt>Owner</dt><dd>{{ $company->name }}</dd>
            <dt>Department</dt><dd>{{ $asset->department->name }}</dd>
            <dt>Location</dt><dd>{{ $asset->location?->name ?: 'Not recorded' }}</dd>
            <dt>Age / Target</dt><dd>{{ $asset->age_years }} yr / {{ $asset->useful_life_years }} yr</dd>
        </dl>
        @if($asset->isDueForReplacement())
            <div class="flex gap-2 rounded-lg bg-amber-50 p-2.5 text-xs text-amber-900 dark:bg-amber-500/10 dark:text-amber-300">
                <i data-lucide="triangle-alert" class="size-4 shrink-0"></i>
                <span>Replacement due. Check the unit's condition before handover.</span>
            </div>
        @endif
    </section>
    <div class="min-w-0 space-y-4 lg:col-start-1 lg:row-span-2 lg:row-start-1">
        <section class="placement-panel">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-semibold"><i data-lucide="building-2" class="size-4 text-brand-500"></i>Customer &amp; site</h2>
                @if(count($modes) > 1)
                    <fieldset class="flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
                        <legend class="sr-only">Customer destination</legend>
                        @foreach($modes as $key => $name)
                            <label class="cursor-pointer">
                                <input class="peer sr-only" type="radio" name="destination" value="{{ $key }}" x-model="mode" @checked($mode === $key)>
                                <span class="block rounded-md px-2.5 py-1.5 text-xs font-semibold text-gray-600 peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow-xs peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:text-gray-400 dark:peer-checked:bg-gray-800 dark:peer-checked:text-brand-300">{{ $name }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @else
                    <input type="hidden" name="destination" value="customer">
                @endif
            </div>
            @if($hasSites)
                <fieldset x-show="mode === 'existing'" :disabled="mode !== 'existing'" x-cloak>
                    <label class="placement-field">Customer / Site *
                        <select name="customer_site_id" class="placement-input" required>
                            <option value="">Select a customer site</option>
                            @foreach($customers as $customer)
                                @foreach($customer->sites as $site)
                                    <option value="{{ $site->id }}" @selected(old('customer_site_id', $placement?->customer_site_id ?? request('site_id')) == $site->id)>{{ $customer->name }} / {{ $site->name }} &middot; {{ $site->address }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </label>
                </fieldset>
            @endif
            <fieldset x-show="mode !== 'existing'" :disabled="mode === 'existing'" class="grid min-w-0 gap-3 sm:grid-cols-2" @if($mode === 'existing') x-cloak @endif>
                @if($customers->isEmpty())
                    <p class="text-xs leading-5 text-gray-600 sm:col-span-2 dark:text-gray-400">Enter the first customer for {{ $company->name }} here. The customer and site will be saved with this placement.</p>
                @else
                    <label class="placement-field" x-show="mode === 'site'" x-cloak>Customer *
                        <select class="placement-input" name="customer_id" :disabled="mode !== 'site'" required>
                            <option value="">Select customer</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="placement-field" x-show="mode === 'customer'">Customer name *
                    <input name="customer_name" class="placement-input" maxlength="150" value="{{ old('customer_name') }}" :disabled="mode !== 'customer'" placeholder="Hospital or organization" required>
                </label>
                <label class="placement-field">Site name *
                    <input name="site_name" class="placement-input" maxlength="150" value="{{ old('site_name') }}" placeholder="Branch, lab or facility" required>
                </label>
                <label class="placement-field sm:col-span-2">Site address *
                    <input name="site_address" class="placement-input" maxlength="300" value="{{ old('site_address') }}" placeholder="Street, building, floor and city" required>
                </label>
            </fieldset>
            <div class="grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2 dark:border-gray-800">
                <label class="placement-field">On-site PIC *
                    <input class="placement-input" name="customer_pic" value="{{ old('customer_pic', $placement?->customer_pic) }}" maxlength="100" placeholder="Name at the customer site" required>
                </label>
                <label class="placement-field">Phone or email *
                    <input class="placement-input" name="contact" value="{{ old('contact', $placement?->contact) }}" maxlength="100" placeholder="On-site phone or email" required>
                </label>
            </div>
        </section>
        <section class="placement-panel">
            <h2 class="flex items-center gap-2 font-semibold"><i data-lucide="users" class="size-4 text-brand-500"></i>Handover participants</h2>
            @if($placement && $placement->handovers->isEmpty())
                <x-form.searchable-select name="internal_pic_id" label="Internal PIC" :required="true"
                    :options="$people->all()" :selected="old('internal_pic_id', $placement->internal_pic_id)"
                    placeholder="Select employee" input-class="placement-input w-full" />
                <p class="ui-muted">This placement has a single handover. You can create separate requester and logistics handovers in
                    <a class="placement-link" href="{{ route('placements.show', $placement) }}#documents">Handover Documents</a>.
                </p>
            @else
                <p class="ui-muted">The on-site PIC is a contact only. Participants are locked once a signed copy is uploaded.</p>
                @foreach(array_keys(App\Models\PlacementDocument::HANDOVERS) as $kind)
                    @php($document = $placement?->handovers->firstWhere('kind', $kind))
                    @if($document?->signed_path)
                        <div class="space-y-2 border-t border-gray-100 pt-3 dark:border-gray-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-semibold">{{ App\Models\PlacementDocument::LABELS[$kind] }}</h3>
                                <x-ui.badge size="sm" color="success">Signed</x-ui.badge>
                            </div>
                            <p class="ui-muted wrap-anywhere">{{ $document->parties['sender']['name'] }} &rarr; {{ $document->parties['receiver']['name'] }}</p>
                            @isset($document->parties['witness'])
                                <p class="ui-meta">Knowing party &middot; {{ $document->parties['witness']['name'] }}</p>
                            @endisset
                        </div>
                    @else
                        @include('pages.placements.participants', ['kind' => $kind, 'savedParties' => $document?->parties ?? []])
                    @endif
                @endforeach
            @endif
            @if($people->isEmpty())
                <p class="text-xs text-amber-800 dark:text-amber-300">No active employees found for {{ $company->name }}.</p>
            @endif
        </section>
        <section class="placement-panel">
            <h2 class="flex items-center gap-2 font-semibold"><i data-lucide="calendar-days" class="size-4 text-brand-500"></i>Purpose &amp; schedule</h2>
            <fieldset class="grid gap-2 sm:grid-cols-3">
                <legend class="sr-only">Placement purpose</legend>
                @foreach(App\Models\AssetPlacement::PURPOSES as $key => $label)
                    <label class="cursor-pointer">
                        <input class="peer sr-only" type="radio" name="purpose" value="{{ $key }}" x-model="purpose" @checked($purpose === $key) required>
                        <span class="flex h-full items-center gap-2 rounded-lg border border-gray-200 px-3 py-3 text-xs font-semibold peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:border-gray-700 dark:peer-checked:bg-brand-500/10 dark:peer-checked:text-brand-300">
                            <i data-lucide="{{ ['instrument' => 'microscope', 'temporary' => 'clock', 'contract' => 'file-text'][$key] }}" class="size-4 shrink-0"></i>{{ $label }}
                        </span>
                    </label>
                @endforeach
            </fieldset>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="placement-field sm:col-span-2" x-show="purpose === 'instrument'" x-cloak>Related instrument *
                    <input class="placement-input" name="instrument" value="{{ old('instrument', $placement?->instrument) }}" maxlength="255" :disabled="purpose !== 'instrument'" :required="purpose === 'instrument'" placeholder="Instrument model or serial number">
                </label>
                <label class="placement-field">Placement date *
                    <input class="placement-input" name="placed_at" type="date" value="{{ $placed }}" x-model="placed" max="{{ today()->toDateString() }}" required>
                </label>
                <label class="placement-field">
                    <span x-text="purpose === 'temporary' ? 'Expected return *' : 'Expected return (optional)'">Expected return</span>
                    <input class="placement-input" name="expected_return_date" type="date" value="{{ old('expected_return_date', $placement?->expected_return_date?->toDateString()) }}" :min="placed" :required="purpose === 'temporary'">
                </label>
                <label class="placement-field sm:col-span-2">Condition, accessories &amp; notes
                    <textarea class="placement-input" rows="2" name="notes" maxlength="500" placeholder="Include any accessories and visible damage on the handover.">{{ old('notes', $placement?->notes) }}</textarea>
                </label>
            </div>
        </section>
    </div>
    <section class="placement-panel lg:col-start-2 lg:row-start-2">
        <h2 class="flex items-center gap-2 font-semibold"><i data-lucide="file-signature" class="size-4 text-brand-500"></i>Handover</h2>
        @if($placement)
            <p class="text-xs font-medium wrap-anywhere">{{ $placement->handover_number }}</p>
            <p class="ui-muted">Changes appear on unsigned handovers. Signed copies and their PDFs keep the original details.</p>
            <div class="flex flex-col gap-2">
                <button class="placement-primary" type="submit"><i data-lucide="check" class="size-4"></i>Save Changes</button>
                <a class="placement-action" href="{{ route('placements.show', $placement) }}">Cancel</a>
            </div>
        @else
            <p class="text-xs leading-5 text-gray-600 dark:text-gray-400">Saving reserves this unit and creates two numbered PDFs. Upload the requester and logistics copies separately after signing.</p>
            <div class="flex flex-col gap-2">
                <button class="placement-primary" @disabled($people->isEmpty())><i data-lucide="file-check" class="size-4"></i>Place &amp; Create Handovers</button>
                <a class="placement-action" href="{{ route('placements.index') }}">Cancel</a>
            </div>
        @endif
    </section>
</form>
