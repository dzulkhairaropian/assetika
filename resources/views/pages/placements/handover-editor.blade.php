@php
    $replacement = $forReplacement ?? false;
    $prefix = $replacement ? 'replacement.' : '';
    $inputName = $replacement ? 'replacement[handovers][]' : 'handovers[]';
    $saved = ($editingPlacement ?? null)?->handovers->keyBy('kind') ?? collect();
    $locked = $saved->whereNotNull('signed_path')->keys()->all();
    $available = array_keys(App\Models\PlacementDocument::HANDOVERS);
    $selection = old($prefix.'handovers', $saved->keys()->all());
    $chosen = array_values(array_intersect($available, array_merge($locked, array_filter((array) $selection, 'is_string'))));
@endphp
<div class="min-w-0 space-y-3" x-data="{ chosen: @js($chosen ?: ['requester']) }">
    @if($saved->isNotEmpty())
        <input type="hidden" name="issued_handovers" value="{{ $saved->pluck('id')->sort()->implode(',') }}">
    @endif
    <p class="ui-muted">Select one or more handovers. Each has its own PDF and signed copy.</p>
    <div class="flex flex-wrap gap-2" role="group" aria-label="Handover documents">
        @foreach($available as $kind)
            @php($label = App\Models\PlacementDocument::LABELS[$kind])
            @if(in_array($kind, $locked, true))
                <span class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs font-medium dark:border-gray-700 dark:bg-white/5">
                    <i data-lucide="lock" class="size-4" aria-hidden="true"></i>{{ $label }}
                </span>
            @else
                <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-lg border px-3 text-xs font-medium focus-visible:ring-2 focus-visible:ring-brand-500 disabled:cursor-default"
                        :class="chosen.includes('{{ $kind }}')
                            ? 'border-brand-300 bg-brand-50 text-brand-700 dark:border-brand-500/50 dark:bg-brand-500/10 dark:text-brand-300'
                            : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'"
                        :aria-pressed="chosen.includes('{{ $kind }}')"
                        :disabled="chosen.length === 1 && chosen.includes('{{ $kind }}')"
                        @click="chosen = chosen.includes('{{ $kind }}') ? chosen.filter(value => value !== '{{ $kind }}') : [...chosen, '{{ $kind }}']">
                    <span aria-hidden="true" x-show="!chosen.includes('{{ $kind }}')"><i data-lucide="plus" class="size-4"></i></span>
                    <span aria-hidden="true" x-show="chosen.includes('{{ $kind }}') && chosen.length === 1"><i data-lucide="check" class="size-4"></i></span>
                    {{ $label }}
                    <span aria-hidden="true" x-show="chosen.includes('{{ $kind }}') && chosen.length > 1"><i data-lucide="x" class="size-4"></i></span>
                </button>
            @endif
        @endforeach
    </div>
    @error($prefix.'handovers')<p class="text-xs text-error-600 dark:text-error-400">{{ $message }}</p>@enderror
    @unless(in_array('requester', $locked, true))
        <fieldset x-cloak x-show="!chosen.includes('requester')" :disabled="chosen.includes('requester')" class="min-w-0">
            <x-form.searchable-select :name="$replacement ? 'replacement[internal_pic_id]' : 'internal_pic_id'"
                label="Internal PIC" :required="true" :detailed="true"
                :selected="old($prefix.'internal_pic_id', ($editingPlacement ?? null)?->internal_pic_id)"
                x-effect="options = placementPeople.filter(person => person.active)"
                placeholder="Select employee" input-class="placement-input w-full" />
            <p class="ui-meta mt-1">Responsible for the placement and its support ticket.</p>
            @error($prefix.'internal_pic_id')<p class="text-xs text-error-600 dark:text-error-400">{{ $message }}</p>@enderror
        </fieldset>
    @endunless
    @foreach($available as $kind)
        @php($document = $saved->get($kind))
        <fieldset class="min-w-0" x-show="chosen.includes('{{ $kind }}')" :disabled="!chosen.includes('{{ $kind }}')" x-cloak>
            <input type="hidden" name="{{ $inputName }}" value="{{ $kind }}">
            @if($document?->signed_path)
                <div class="space-y-2 border-t border-gray-100 pt-3 dark:border-gray-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold">{{ App\Models\PlacementDocument::LABELS[$kind] }}</h3>
                        <x-ui.badge size="sm" color="success">Signed</x-ui.badge>
                    </div>
                    @include('pages.placements.parties')
                </div>
            @else
                @include('pages.placements.participants', ['savedParties' => $document?->parties ?? []])
            @endif
        </fieldset>
        @if($document && !$document->signed_path)
            <p x-cloak x-show="!chosen.includes('{{ $kind }}')" class="ui-meta wrap-anywhere" role="status">
                Saving will remove unsigned handover {{ $document->number }}.
            </p>
        @endif
    @endforeach
</div>
